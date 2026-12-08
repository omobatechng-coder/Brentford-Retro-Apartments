<?php
declare(strict_types=1);

class PricingEngine
{
    /**
     * Calculate exact stay pricing with weekend, holiday, seasonal, promotional,
     * corporate, extended-stay discounts, extra guests, breakfast, late checkout,
     * deposit, and tax rules.
     */
    public static function calculate(
        array $category,
        string $checkIn,
        string $checkOut,
        int $adults = 1,
        int $children = 0,
        bool $includeBreakfast = false,
        bool $lateCheckout = false,
        ?string $promoCode = null
    ): array {
        $inDt  = new DateTimeImmutable($checkIn);
        $outDt = new DateTimeImmutable($checkOut);
        $nights = (int)$inDt->diff($outDt)->days;

        if ($nights < 1) {
            return ['ok' => false, 'error' => 'Check-out date must be after check-in date.'];
        }
        if ($nights < (int)$category['min_stay']) {
            return ['ok' => false, 'error' => "Minimum stay for {$category['name']} is {$category['min_stay']} night(s)."];
        }
        if ($nights > (int)$category['max_stay']) {
            return ['ok' => false, 'error' => "Maximum online stay for {$category['name']} is {$category['max_stay']} nights. Please contact reception for longer stays."];
        }
        $totalGuests = $adults + $children;
        if ($totalGuests > (int)$category['max_occupancy']) {
            return ['ok' => false, 'error' => "{$category['name']} accommodates up to {$category['max_occupancy']} guest(s)."];
        }

        // Load active rate rules applicable to this category (or global rules)
        $rules = Database::fetchAll(
            'SELECT * FROM rate_rules
             WHERE is_active = 1 AND (category_id IS NULL OR category_id = ?)
             ORDER BY priority ASC, id ASC',
            [$category['id']]
        );

        $promoCodeNorm = strtoupper(trim((string)$promoCode));
        $promoMatched  = false;
        $nightBreakdown = [];
        $subtotal = 0.0;
        $discountTotal = 0.0;

        for ($i = 0; $i < $nights; $i++) {
            $day = $inDt->modify("+{$i} days");
            $dayStr = $day->format('Y-m-d');
            $dow = (int)$day->format('N'); // 1=Mon .. 5=Fri, 6=Sat, 7=Sun

            $baseRate = (float)$category['base_rate'];
            $appliedLabel = 'Standard Rate';

            // Category weekend rate (Fri & Sat nights)
            if (($dow === 5 || $dow === 6) && $category['weekend_rate'] !== null && (float)$category['weekend_rate'] > 0) {
                $baseRate = (float)$category['weekend_rate'];
                $appliedLabel = 'Weekend Rate';
            }

            $nightRate = $baseRate;
            $nightDiscount = 0.0;

            foreach ($rules as $rule) {
                if ((int)$rule['min_nights'] > $nights) {
                    continue;
                }
                if (!empty($rule['start_date']) && $dayStr < $rule['start_date']) {
                    continue;
                }
                if (!empty($rule['end_date']) && $dayStr > $rule['end_date']) {
                    continue;
                }
                if (!empty($rule['days_of_week'])) {
                    $allowedDays = array_map('intval', explode(',', $rule['days_of_week']));
                    if (!in_array($dow, $allowedDays, true)) {
                        continue;
                    }
                }
                if (!empty($rule['promo_code'])) {
                    if ($promoCodeNorm === '' || strtoupper(trim($rule['promo_code'])) !== $promoCodeNorm) {
                        continue;
                    }
                    $promoMatched = true;
                }

                $val = (float)$rule['value'];
                switch ($rule['adjustment_type']) {
                    case 'fixed_rate':
                        $nightRate = $val;
                        $appliedLabel = $rule['name'];
                        break;
                    case 'percent_markup':
                        $nightRate += round($nightRate * ($val / 100), 2);
                        $appliedLabel = $rule['name'];
                        break;
                    case 'percent_discount':
                        $disc = round($nightRate * ($val / 100), 2);
                        $nightDiscount += $disc;
                        $appliedLabel .= ' (' . $rule['name'] . ')';
                        break;
                    case 'fixed_discount':
                        $nightDiscount += min($nightRate, $val);
                        $appliedLabel .= ' (' . $rule['name'] . ')';
                        break;
                }
            }

            $subtotal += $nightRate;
            $discountTotal += min($nightRate, $nightDiscount);
            $nightBreakdown[] = [
                'date'     => $dayStr,
                'rate'     => $nightRate,
                'discount' => min($nightRate, $nightDiscount),
                'label'    => $appliedLabel,
            ];
        }

        // Extra guests
        $extraGuests = max(0, $totalGuests - (int)$category['base_occupancy']);
        $extraGuestCharges = $extraGuests * (float)$category['extra_guest_fee'] * $nights;

        // Breakfast add-on (only if not already included and breakfast_rate > 0)
        $breakfastCharges = 0.0;
        if ($includeBreakfast && (int)$category['breakfast_included'] === 0 && (float)$category['breakfast_rate'] > 0) {
            $breakfastCharges = (float)$category['breakfast_rate'] * $totalGuests * $nights;
        }

        // Late checkout charge
        $lateCheckoutCharge = $lateCheckout ? (float)$category['late_checkout_fee'] : 0.0;

        $extraCharges = round($extraGuestCharges + $breakfastCharges + $lateCheckoutCharge, 2);
        $taxable = max(0.0, ($subtotal - $discountTotal) + $extraCharges);
        $taxPercent = (float)Settings::get('tax_rate_percent', '0');
        $taxAmount = round($taxable * ($taxPercent / 100), 2);
        $totalAmount = round($taxable + $taxAmount, 2);
        $depositPct  = (float)$category['deposit_percent'];
        $depositReq  = round($totalAmount * ($depositPct / 100), 2);

        return [
            'ok'                => true,
            'nights'            => $nights,
            'avg_nightly_rate'  => round($subtotal / $nights, 2),
            'subtotal'          => round($subtotal, 2),
            'discount_amount'   => round($discountTotal, 2),
            'extra_guests'      => $extraGuests,
            'extra_guest_fee'   => $extraGuestCharges,
            'breakfast_fee'     => $breakfastCharges,
            'late_checkout_fee' => $lateCheckoutCharge,
            'extra_charges'     => $extraCharges,
            'tax_percent'       => $taxPercent,
            'tax_amount'        => $taxAmount,
            'total_amount'      => $totalAmount,
            'deposit_percent'   => $depositPct,
            'deposit_required'  => $depositReq,
            'promo_applied'     => $promoMatched ? $promoCodeNorm : null,
            'promo_invalid'     => ($promoCodeNorm !== '' && !$promoMatched),
            'breakdown'         => $nightBreakdown,
        ];
    }
}
