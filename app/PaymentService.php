<?php
declare(strict_types=1);

class PaymentService
{
    /**
     * Record a payment or refund idempotently.
     * Manual bank transfers ALWAYS enter 'pending_verification' unless explicitly verified by an authorised admin.
     */
    public static function record(array $data, ?int $adminId = null): array
    {
        $resId   = (int)($data['reservation_id'] ?? 0);
        $amount  = round((float)($data['amount'] ?? 0), 2);
        $gateway = (string)($data['gateway'] ?? 'bank_transfer');
        $type    = (string)($data['payment_type'] ?? 'deposit');
        $gwRef   = trim((string)($data['gateway_reference'] ?? ''));
        $note    = trim((string)($data['proof_note'] ?? ''));
        $verifyNow = !empty($data['verify_now']) && $adminId !== null;
        $idempKey = trim((string)($data['idempotency_key'] ?? ''));

        $res = ReservationEngine::getById($resId);
        if (!$res) {
            return ['ok' => false, 'error' => 'Reservation not found.'];
        }
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Payment amount must be greater than zero.'];
        }
        $allowedGateways = ['bank_transfer', 'cash', 'pos', 'paystack', 'flutterwave', 'manual_refund'];
        if (!in_array($gateway, $allowedGateways, true)) {
            return ['ok' => false, 'error' => 'Invalid payment method.'];
        }
        if ($idempKey === '') {
            $idempKey = $gwRef !== '' ? ($gateway . ':' . $gwRef) : ('pay_' . $resId . '_' . bin2hex(random_bytes(8)));
        }

        // Duplicate/idempotency check
        $dup = Database::fetch('SELECT * FROM payments WHERE idempotency_key = ? LIMIT 1', [$idempKey]);
        if ($dup) {
            return ['ok' => true, 'duplicate' => true, 'payment' => $dup, 'message' => 'Payment already recorded (duplicate prevented).'];
        }

        // Manual bank transfers NEVER auto-verify without explicit admin verification
        if ($type === 'refund' || $gateway === 'manual_refund') {
            $status = $verifyNow ? 'refunded' : 'pending_verification';
            $type   = 'refund';
        } elseif ($gateway === 'bank_transfer') {
            $status = $verifyNow ? 'verified' : 'pending_verification';
        } elseif (in_array($gateway, ['cash', 'pos'], true) && $adminId !== null) {
            $status = 'verified';
        } else {
            $status = !empty($data['server_verified']) ? 'verified' : 'pending_verification';
        }

        $payRef = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $payId = Database::transaction(function () use ($resId, $payRef, $idempKey, $gateway, $type, $amount, $status, $gwRef, $note, $adminId, $data) {
            $id = Database::insert('payments', [
                'reservation_id'    => $resId,
                'payment_ref'       => $payRef,
                'idempotency_key'   => $idempKey,
                'gateway'           => $gateway,
                'payment_type'      => $type,
                'amount'            => $amount,
                'currency'          => Settings::get('currency_code', 'NGN'),
                'status'            => $status,
                'gateway_reference' => $gwRef !== '' ? $gwRef : null,
                'gateway_payload'   => !empty($data['gateway_payload']) ? (string)$data['gateway_payload'] : null,
                'proof_note'        => $note !== '' ? $note : null,
                'verified_by'       => in_array($status, ['verified', 'refunded'], true) ? $adminId : null,
                'verified_at'       => in_array($status, ['verified', 'refunded'], true) ? date('Y-m-d H:i:s') : null,
                'paid_at'           => !empty($data['paid_at']) ? $data['paid_at'] : date('Y-m-d H:i:s'),
            ]);

            self::recalculateReservationTotals($resId);
            return $id;
        });

        // Automatically issue receipt if verified payment
        if ($status === 'verified') {
            InvoiceService::issueForReservation($resId, 'receipt', $payId, $adminId);
        }

        Logger::activity('payment_recorded', 'payment', $payId, "Recorded {$type} ({$gateway}) of " . money($amount) . " [{$status}] for {$res['booking_ref']}", $adminId);
        return ['ok' => true, 'payment_id' => $payId, 'payment' => Database::fetch('SELECT * FROM payments WHERE id = ?', [$payId])];
    }

    public static function verifyPayment(int $paymentId, int $adminId, bool $autoConfirmBooking = true): array
    {
        $pay = Database::fetch('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        if (!$pay) {
            return ['ok' => false, 'error' => 'Payment record not found.'];
        }
        if ($pay['status'] === 'verified') {
            return ['ok' => true, 'message' => 'Payment is already verified.'];
        }

        Database::transaction(function () use ($pay, $adminId, $autoConfirmBooking): void {
            $newStatus = $pay['payment_type'] === 'refund' ? 'refunded' : 'verified';
            Database::update('payments', [
                'status'      => $newStatus,
                'verified_by' => $adminId,
                'verified_at' => date('Y-m-d H:i:s'),
            ], 'id = ?', [$pay['id']]);

            self::recalculateReservationTotals((int)$pay['reservation_id']);

            if ($autoConfirmBooking && $newStatus === 'verified') {
                $res = Database::fetch('SELECT status FROM reservations WHERE id = ?', [$pay['reservation_id']]);
                if ($res && in_array($res['status'], ['pending', 'awaiting_payment'], true)) {
                    Database::update('reservations', [
                        'status'          => 'confirmed',
                        'hold_expires_at' => null,
                    ], 'id = ?', [$pay['reservation_id']]);
                    Database::insert('reservation_history', [
                        'reservation_id' => $pay['reservation_id'],
                        'action'         => 'confirmed_on_payment',
                        'old_status'     => $res['status'],
                        'new_status'     => 'confirmed',
                        'notes'          => "Payment {$pay['payment_ref']} verified by administrator",
                        'admin_id'       => $adminId,
                    ]);
                }
            }
        });

        InvoiceService::issueForReservation((int)$pay['reservation_id'], 'receipt', (int)$pay['id'], $adminId);
        Logger::activity('payment_verified', 'payment', $paymentId, "Verified payment {$pay['payment_ref']} (" . money($pay['amount']) . ")", $adminId);
        return ['ok' => true];
    }

    public static function recalculateReservationTotals(int $reservationId): void
    {
        $res = Database::fetch('SELECT total_amount, deposit_required FROM reservations WHERE id = ?', [$reservationId]);
        if (!$res) {
            return;
        }
        $verifiedPaid = (float)Database::fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE reservation_id = ? AND status = 'verified' AND payment_type != 'refund'",
            [$reservationId],
            0
        );
        $refunded = (float)Database::fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE reservation_id = ? AND status = 'refunded' AND payment_type = 'refund'",
            [$reservationId],
            0
        );
        $netPaid = max(0.0, round($verifiedPaid - $refunded, 2));
        $total   = (float)$res['total_amount'];
        $balance = max(0.0, round($total - $netPaid, 2));
        $deposit = (float)$res['deposit_required'];

        if ($refunded > 0 && $netPaid <= 0) {
            $payStatus = 'refunded';
        } elseif ($netPaid >= $total && $total > 0) {
            $payStatus = 'fully_paid';
        } elseif ($netPaid >= $deposit && $deposit > 0) {
            $payStatus = 'deposit_paid';
        } elseif ($netPaid > 0) {
            $payStatus = 'partially_paid';
        } else {
            $payStatus = 'unpaid';
        }

        Database::update('reservations', [
            'amount_paid'    => $netPaid,
            'balance_due'    => $balance,
            'payment_status' => $payStatus,
        ], 'id = ?', [$reservationId]);
    }

    /**
     * Server-side Paystack transaction verification (never trusts browser redirect alone).
     */
    public static function verifyPaystackTransaction(string $reference): array
    {
        if (is_staging() && !str_starts_with(Settings::get('paystack_secret_key', ''), 'sk_test_')) {
            return ['ok' => false, 'error' => 'Live payment settlement is disabled in staging mode. Use sandbox test keys (sk_test_) or manual test payment records.'];
        }
        $secret = Settings::get('paystack_secret_key', '');
        if ($secret === '' || Settings::get('paystack_enabled', '0') !== '1') {
            return ['ok' => false, 'error' => 'Paystack integration is not configured.'];
        }
        $ch = curl_init('https://api.paystack.co/transaction/verify/' . rawurlencode($reference));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $secret],
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = json_decode((string)$resp, true);
        if ($code !== 200 || empty($json['status']) || ($json['data']['status'] ?? '') !== 'success') {
            return ['ok' => false, 'error' => 'Paystack server verification failed.', 'raw' => $resp];
        }

        $bookingRef = (string)($json['data']['metadata']['booking_ref'] ?? '');
        $res = $bookingRef ? ReservationEngine::getByRef($bookingRef) : null;
        if (!$res) {
            return ['ok' => false, 'error' => 'Reservation not found for Paystack reference.'];
        }
        $amountNgn = round(((float)$json['data']['amount']) / 100, 2);
        return self::record([
            'reservation_id'    => (int)$res['id'],
            'amount'            => $amountNgn,
            'gateway'           => 'paystack',
            'payment_type'      => $amountNgn >= (float)$res['balance_due'] ? 'full_payment' : 'deposit',
            'gateway_reference' => $reference,
            'idempotency_key'   => 'paystack:' . $reference,
            'gateway_payload'   => (string)$resp,
            'server_verified'   => true,
        ]);
    }

    /**
     * Validate Paystack webhook HMAC-SHA512 signature before processing.
     */
    public static function handlePaystackWebhook(string $rawBody, string $signatureHeader): array
    {
        $secret = Settings::get('paystack_secret_key', '');
        if ($secret === '') {
            return ['ok' => false, 'status' => 400, 'error' => 'Paystack secret not configured'];
        }
        $expected = hash_hmac('sha512', $rawBody, $secret);
        if (!hash_equals($expected, $signatureHeader)) {
            Logger::error('Invalid Paystack webhook signature rejected');
            return ['ok' => false, 'status' => 401, 'error' => 'Invalid webhook signature'];
        }
        $event = json_decode($rawBody, true);
        if (($event['event'] ?? '') === 'charge.success' && !empty($event['data']['reference'])) {
            $res = self::verifyPaystackTransaction((string)$event['data']['reference']);
            return ['ok' => $res['ok'], 'status' => 200, 'result' => $res];
        }
        return ['ok' => true, 'status' => 200, 'message' => 'Event ignored'];
    }

    /**
     * Validate Flutterwave webhook verif-hash and verify transaction server-side.
     */
    public static function handleFlutterwaveWebhook(string $rawBody, string $verifHash): array
    {
        $expectedHash = Settings::get('flutterwave_webhook_hash', '');
        $secret = Settings::get('flutterwave_secret_key', '');
        if ($expectedHash === '' || !hash_equals($expectedHash, $verifHash)) {
            Logger::error('Invalid Flutterwave webhook hash rejected');
            return ['ok' => false, 'status' => 401, 'error' => 'Invalid webhook signature'];
        }
        $payload = json_decode($rawBody, true);
        $txId = $payload['data']['id'] ?? null;
        if (($payload['event'] ?? '') !== 'charge.completed' || !$txId || $secret === '') {
            return ['ok' => true, 'status' => 200, 'message' => 'Event ignored'];
        }

        // Server-side verification call
        $ch = curl_init("https://api.flutterwave.com/v3/transactions/{$txId}/verify");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $secret],
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $json = json_decode((string)$resp, true);
        if ($code !== 200 || ($json['data']['status'] ?? '') !== 'successful') {
            return ['ok' => false, 'status' => 400, 'error' => 'Flutterwave verification failed'];
        }

        $txRef = (string)($json['data']['tx_ref'] ?? '');
        $bookingRef = (string)($json['data']['meta']['booking_ref'] ?? $txRef);
        $res = ReservationEngine::getByRef($bookingRef);
        if (!$res) {
            return ['ok' => false, 'status' => 404, 'error' => 'Booking not found'];
        }
        $amount = (float)$json['data']['amount'];
        $rec = self::record([
            'reservation_id'    => (int)$res['id'],
            'amount'            => $amount,
            'gateway'           => 'flutterwave',
            'payment_type'      => $amount >= (float)$res['balance_due'] ? 'full_payment' : 'deposit',
            'gateway_reference' => (string)$txId,
            'idempotency_key'   => 'flutterwave:' . $txId,
            'gateway_payload'   => (string)$resp,
            'server_verified'   => true,
        ]);
        return ['ok' => $rec['ok'], 'status' => 200, 'result' => $rec];
    }
}
