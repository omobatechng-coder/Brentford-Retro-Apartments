<?php
declare(strict_types=1);

class ReservationEngine
{
    public const BLOCKING_STATUSES = ['pending', 'awaiting_payment', 'confirmed', 'checked_in'];

    /**
     * Release expired temporary holds so abandoned reservations never lock rooms permanently.
     */
    public static function expireStaleHolds(): int
    {
        $now = date('Y-m-d H:i:s');
        $stale = Database::fetchAll(
            "SELECT id, booking_ref FROM reservations
             WHERE status IN ('pending','awaiting_payment')
               AND payment_status = 'unpaid'
               AND hold_expires_at IS NOT NULL
               AND hold_expires_at < ?",
            [$now]
        );
        $count = 0;
        foreach ($stale as $row) {
            Database::update('reservations', [
                'status'              => 'cancelled',
                'cancelled_at'        => date('Y-m-d H:i:s'),
                'cancellation_reason' => 'Temporary booking hold expired automatically without payment/confirmation.',
            ], 'id = ?', [$row['id']]);
            Database::insert('reservation_history', [
                'reservation_id' => $row['id'],
                'action'         => 'hold_expired',
                'old_status'     => 'pending',
                'new_status'     => 'cancelled',
                'notes'          => 'Auto-released expired hold',
            ]);
            $count++;
        }
        return $count;
    }

    /**
     * Find available physical rooms for a given category and date range.
     * Excludes rooms in maintenance/out_of_service, blackout dates, and overlapping reservations.
     */
    public static function findAvailablePhysicalRooms(
        int $categoryId,
        string $checkIn,
        string $checkOut,
        ?int $excludeReservationId = null,
        bool $forUpdate = false
    ): array {
        // Check category-level blackout first
        $catBlackout = Database::fetch(
            'SELECT reason FROM blackout_dates
             WHERE (category_id = ? OR (category_id IS NULL AND physical_room_id IS NULL))
               AND start_date < ? AND end_date > ?
             LIMIT 1',
            [$categoryId, $checkOut, $checkIn]
        );
        if ($catBlackout) {
            return [];
        }

        $lockSql = $forUpdate ? ' FOR UPDATE' : '';
        $units = Database::fetchAll(
            "SELECT * FROM physical_rooms
             WHERE category_id = ?
               AND is_bookable = 1
               AND status NOT IN ('maintenance','out_of_service')
             ORDER BY room_number ASC{$lockSql}",
            [$categoryId]
        );
        if (!$units) {
            return [];
        }

        $params = [$checkOut, $checkIn];
        $excludeSql = '';
        if ($excludeReservationId) {
            $excludeSql = ' AND id != ?';
            $params[] = $excludeReservationId;
        }

        // Overlapping reservations on specific physical rooms
        $busyRows = Database::fetchAll(
            "SELECT physical_room_id FROM reservations
             WHERE physical_room_id IS NOT NULL
               AND status IN ('pending','awaiting_payment','confirmed','checked_in')
               AND check_in_date < ? AND check_out_date > ?{$excludeSql}{$lockSql}",
            $params
        );
        $busyIds = array_map('intval', array_column($busyRows, 'physical_room_id'));

        // Physical-room-level blackout dates
        $boRows = Database::fetchAll(
            'SELECT physical_room_id FROM blackout_dates
             WHERE physical_room_id IS NOT NULL
               AND start_date < ? AND end_date > ?',
            [$checkOut, $checkIn]
        );
        $busyIds = array_merge($busyIds, array_map('intval', array_column($boRows, 'physical_room_id')));

        // Count unassigned category bookings overlapping these dates
        $unassignedParams = [$categoryId, $checkOut, $checkIn];
        $unassignedSql = "SELECT COUNT(*) FROM reservations
                          WHERE room_category_id = ?
                            AND physical_room_id IS NULL
                            AND status IN ('pending','awaiting_payment','confirmed','checked_in')
                            AND check_in_date < ? AND check_out_date > ?";
        if ($excludeReservationId) {
            $unassignedSql .= ' AND id != ?';
            $unassignedParams[] = $excludeReservationId;
        }
        $unassignedCount = (int)Database::fetchColumn($unassignedSql, $unassignedParams, 0);

        $available = array_values(array_filter($units, fn($u) => !in_array((int)$u['id'], $busyIds, true)));
        if ($unassignedCount > 0) {
            $available = array_slice($available, $unassignedCount);
        }
        return $available;
    }

    /**
     * Search all published categories with live room count and calculated rate.
     */
    public static function searchAvailability(
        string $checkIn,
        string $checkOut,
        int $adults = 1,
        int $children = 0,
        bool $includeBreakfast = false,
        bool $lateCheckout = false,
        ?string $promoCode = null
    ): array {
        self::expireStaleHolds();

        if (!valid_date($checkIn) || !valid_date($checkOut)) {
            return ['ok' => false, 'error' => 'Please enter valid check-in and check-out dates.'];
        }
        $today = date('Y-m-d');
        if ($checkIn < $today) {
            return ['ok' => false, 'error' => 'Check-in date cannot be in the past.'];
        }
        if ($checkOut <= $checkIn) {
            return ['ok' => false, 'error' => 'Check-out date must be at least one night after check-in.'];
        }

        $categories = Database::fetchAll(
            'SELECT * FROM room_categories WHERE is_published = 1 ORDER BY sort_order ASC, id ASC'
        );

        $results = [];
        foreach ($categories as $cat) {
            $availUnits = self::findAvailablePhysicalRooms((int)$cat['id'], $checkIn, $checkOut);
            $pricing = PricingEngine::calculate($cat, $checkIn, $checkOut, $adults, $children, $includeBreakfast, $lateCheckout, $promoCode);
            $photos = Database::fetchAll(
                'SELECT m.* FROM room_photos rp JOIN media_library m ON m.id = rp.media_id
                 WHERE rp.category_id = ? AND m.is_visible = 1 ORDER BY rp.is_primary DESC, rp.sort_order ASC',
                [$cat['id']]
            );
            $results[] = [
                'category'        => $cat,
                'available_count' => count($availUnits),
                'available_units' => $availUnits,
                'pricing'         => $pricing,
                'photos'          => $photos,
                'fits_guests'     => (($adults + $children) <= (int)$cat['max_occupancy']),
            ];
        }
        return ['ok' => true, 'rooms' => $results];
    }

    /**
     * Concurrency-safe booking creation inside a MySQL transaction with row locking.
     */
    public static function createReservation(array $data, ?int $adminId = null): array
    {
        self::expireStaleHolds();

        $checkIn  = trim((string)($data['check_in_date'] ?? ''));
        $checkOut = trim((string)($data['check_out_date'] ?? ''));
        $catId    = (int)($data['room_category_id'] ?? 0);
        $adults   = max(1, (int)($data['adults'] ?? 1));
        $children = max(0, (int)($data['children'] ?? 0));
        $fullName = trim((string)($data['full_name'] ?? ''));
        $phone    = sanitize_phone((string)($data['phone'] ?? ''));
        $email    = trim((string)($data['email'] ?? ''));
        $source   = (string)($data['source'] ?? 'website');
        $special  = trim((string)($data['special_requests'] ?? ''));
        $promo    = trim((string)($data['promo_code'] ?? ''));
        $breakfast = !empty($data['include_breakfast']);
        $lateCo    = !empty($data['late_checkout']);
        $preferredUnitId = !empty($data['physical_room_id']) ? (int)$data['physical_room_id'] : null;

        if ($fullName === '' || strlen($phone) < 7) {
            return ['ok' => false, 'error' => 'Please enter your full name and a valid telephone/WhatsApp number.'];
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.'];
        }
        if (!valid_date($checkIn) || !valid_date($checkOut) || $checkOut <= $checkIn) {
            return ['ok' => false, 'error' => 'Please select valid check-in and check-out dates.'];
        }
        if (!$adminId && $checkIn < date('Y-m-d')) {
            return ['ok' => false, 'error' => 'Check-in date cannot be in the past.'];
        }

        $category = Database::fetch('SELECT * FROM room_categories WHERE id = ?', [$catId]);
        if (!$category || (!$adminId && (int)$category['is_published'] !== 1)) {
            return ['ok' => false, 'error' => 'Selected room category is not available.'];
        }

        $pricing = PricingEngine::calculate($category, $checkIn, $checkOut, $adults, $children, $breakfast, $lateCo, $promo);
        if (!$pricing['ok']) {
            return ['ok' => false, 'error' => $pricing['error']];
        }

        try {
            $result = Database::transaction(function () use (
                $category, $checkIn, $checkOut, $adults, $children, $fullName, $phone, $email,
                $source, $special, $promo, $breakfast, $lateCo, $preferredUnitId, $pricing, $adminId
            ) {
                // Acquire FOR UPDATE row locks on physical_rooms and active reservations to prevent race conditions
                $availUnits = self::findAvailablePhysicalRooms((int)$category['id'], $checkIn, $checkOut, null, true);
                if (empty($availUnits)) {
                    throw new RuntimeException('No rooms in the ' . $category['name'] . ' category are available for those dates. Please choose alternative dates or another suite.');
                }

                $assignedUnit = $availUnits[0];
                if ($preferredUnitId) {
                    $found = null;
                    foreach ($availUnits as $u) {
                        if ((int)$u['id'] === $preferredUnitId) {
                            $found = $u;
                            break;
                        }
                    }
                    if (!$found) {
                        throw new RuntimeException('The requested physical room unit is already booked or unavailable for those dates.');
                    }
                    $assignedUnit = $found;
                }

                // Upsert guest record
                $guest = Database::fetch('SELECT * FROM guests WHERE phone = ? LIMIT 1', [$phone]);
                if (!$guest && $email !== '') {
                    $guest = Database::fetch('SELECT * FROM guests WHERE email = ? LIMIT 1', [$email]);
                }
                if ($guest) {
                    $guestId = (int)$guest['id'];
                    Database::update('guests', [
                        'full_name' => $fullName,
                        'email'     => $email !== '' ? $email : $guest['email'],
                        'whatsapp_number' => $guest['whatsapp_number'] ?: $phone,
                    ], 'id = ?', [$guestId]);
                } else {
                    $guestId = Database::insert('guests', [
                        'full_name'         => $fullName,
                        'email'             => $email !== '' ? $email : null,
                        'phone'             => $phone,
                        'whatsapp_number'   => $phone,
                        'privacy_consent'   => 1,
                        'consent_timestamp' => date('Y-m-d H:i:s'),
                    ]);
                }

                // Generate unique Booking Reference BRA-YYYY-NNNN
                $year = date('Y');
                $seq = (int)Database::fetchColumn(
                    'SELECT COUNT(*) FROM reservations WHERE YEAR(created_at) = ?',
                    [$year],
                    0
                ) + 1;
                do {
                    $bookingRef = sprintf('BRA-%s-%04d', $year, $seq);
                    $exists = Database::fetchColumn('SELECT id FROM reservations WHERE booking_ref = ?', [$bookingRef]);
                    $seq++;
                } while ($exists);

                $holdMins = max(15, (int)Settings::get('hold_duration_minutes', '30'));
                $holdExpires = ($source === 'website')
                    ? date('Y-m-d H:i:s', time() + ($holdMins * 60))
                    : null;

                $status = ($source === 'walk_in' && $adminId) ? 'confirmed' : 'pending';

                $resId = Database::insert('reservations', [
                    'booking_ref'         => $bookingRef,
                    'guest_id'            => $guestId,
                    'room_category_id'    => (int)$category['id'],
                    'physical_room_id'    => (int)$assignedUnit['id'],
                    'source'              => $source,
                    'check_in_date'       => $checkIn,
                    'check_out_date'      => $checkOut,
                    'nights'              => $pricing['nights'],
                    'adults'              => $adults,
                    'children'            => $children,
                    'extra_guests'        => $pricing['extra_guests'],
                    'include_breakfast'   => $breakfast ? 1 : 0,
                    'late_checkout'       => $lateCo ? 1 : 0,
                    'promo_code'          => $pricing['promo_applied'],
                    'nightly_rate'        => $pricing['avg_nightly_rate'],
                    'rate_breakdown_json' => json_encode($pricing['breakdown']),
                    'subtotal'            => $pricing['subtotal'],
                    'discount_amount'     => $pricing['discount_amount'],
                    'extra_charges'       => $pricing['extra_charges'],
                    'tax_amount'          => $pricing['tax_amount'],
                    'total_amount'        => $pricing['total_amount'],
                    'deposit_required'    => $pricing['deposit_required'],
                    'amount_paid'         => 0.00,
                    'balance_due'         => $pricing['total_amount'],
                    'status'              => $status,
                    'payment_status'      => 'unpaid',
                    'hold_expires_at'     => $holdExpires,
                    'special_requests'    => $special !== '' ? $special : null,
                    'created_by'          => $adminId,
                ]);

                Database::insert('reservation_history', [
                    'reservation_id' => $resId,
                    'action'         => 'created',
                    'old_status'     => null,
                    'new_status'     => $status,
                    'new_room_id'    => (int)$assignedUnit['id'],
                    'notes'          => "Reservation created via {$source}; assigned Room {$assignedUnit['room_number']}",
                    'admin_id'       => $adminId,
                ]);

                return [
                    'id'          => $resId,
                    'booking_ref' => $bookingRef,
                    'room_number' => $assignedUnit['room_number'],
                ];
            });

            $fullBooking = self::getById($result['id']);
            // Log prepared WhatsApp booking message & optional email notification
            $waUrl = WhatsAppService::buildNewReservationLink($fullBooking);
            Logger::activity('reservation_created', 'reservation', $result['id'], "Booking {$result['booking_ref']} created for {$fullName}", $adminId);

            return [
                'ok'           => true,
                'reservation'  => $fullBooking,
                'whatsapp_url' => $waUrl,
            ];
        } catch (RuntimeException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public static function getById(int $id): ?array
    {
        return Database::fetch(
            'SELECT r.*, g.full_name AS guest_name, g.phone AS guest_phone, g.email AS guest_email,
                    g.whatsapp_number AS guest_whatsapp,
                    rc.name AS category_name, rc.slug AS category_slug, rc.base_rate AS category_base_rate,
                    pr.room_number, pr.status AS physical_room_status, pr.floor_label
             FROM reservations r
             JOIN guests g ON g.id = r.guest_id
             JOIN room_categories rc ON rc.id = r.room_category_id
             LEFT JOIN physical_rooms pr ON pr.id = r.physical_room_id
             WHERE r.id = ?',
            [$id]
        );
    }

    public static function getByRef(string $ref): ?array
    {
        $id = Database::fetchColumn('SELECT id FROM reservations WHERE booking_ref = ?', [trim($ref)]);
        return $id ? self::getById((int)$id) : null;
    }

    public static function changeStatus(int $reservationId, string $newStatus, ?string $notes = null, ?int $adminId = null): array
    {
        $res = self::getById($reservationId);
        if (!$res) {
            return ['ok' => false, 'error' => 'Reservation not found.'];
        }
        $allowed = ['pending', 'awaiting_payment', 'confirmed', 'checked_in', 'checked_out', 'cancelled', 'no_show'];
        if (!in_array($newStatus, $allowed, true)) {
            return ['ok' => false, 'error' => 'Invalid status.'];
        }

        // Prevent check-in into dirty/maintenance room
        if ($newStatus === 'checked_in' && !empty($res['physical_room_id'])) {
            $room = Database::fetch('SELECT * FROM physical_rooms WHERE id = ?', [$res['physical_room_id']]);
            if ($room && in_array($room['status'], ['dirty', 'cleaning', 'maintenance', 'out_of_service'], true)) {
                return ['ok' => false, 'error' => "Room {$room['room_number']} is currently '{$room['status']}' and cannot be checked in until clean & ready."];
            }
        }

        Database::transaction(function () use ($res, $newStatus, $notes, $adminId): void {
            $update = ['status' => $newStatus];
            if ($newStatus === 'confirmed') {
                $update['hold_expires_at'] = null;
            }
            if ($newStatus === 'checked_in') {
                $update['checked_in_at'] = date('Y-m-d H:i:s');
                $update['hold_expires_at'] = null;
                if (!empty($res['physical_room_id'])) {
                    Database::update('physical_rooms', ['status' => 'occupied'], 'id = ?', [$res['physical_room_id']]);
                }
            }
            if ($newStatus === 'checked_out') {
                $update['checked_out_at'] = date('Y-m-d H:i:s');
                if (!empty($res['physical_room_id'])) {
                    Database::update('physical_rooms', ['status' => 'dirty'], 'id = ?', [$res['physical_room_id']]);
                    // Automatically create checkout cleaning task in Housekeeping
                    Database::insert('housekeeping_tasks', [
                        'physical_room_id' => $res['physical_room_id'],
                        'task_type'        => 'checkout_clean',
                        'status'           => 'pending',
                        'priority'         => 'high',
                        'notes'            => "Auto-created on check-out of {$res['booking_ref']} ({$res['guest_name']})",
                        'created_by'       => $adminId,
                    ]);
                }
            }
            if ($newStatus === 'cancelled') {
                $update['cancelled_at'] = date('Y-m-d H:i:s');
                $update['cancellation_reason'] = $notes ?: 'Cancelled by administration';
                if (!empty($res['physical_room_id']) && $res['physical_room_status'] === 'occupied') {
                    Database::update('physical_rooms', ['status' => 'dirty'], 'id = ?', [$res['physical_room_id']]);
                }
            }

            Database::update('reservations', $update, 'id = ?', [$res['id']]);
            Database::insert('reservation_history', [
                'reservation_id' => $res['id'],
                'action'         => 'status_changed',
                'old_status'     => $res['status'],
                'new_status'     => $newStatus,
                'notes'          => $notes,
                'admin_id'       => $adminId,
            ]);
        });

        Logger::activity('reservation_status_updated', 'reservation', $reservationId, "Booking {$res['booking_ref']}: {$res['status']} -> {$newStatus}", $adminId);
        return ['ok' => true, 'reservation' => self::getById($reservationId)];
    }

    public static function transferRoom(int $reservationId, int $newPhysicalRoomId, ?string $reason = null, ?int $adminId = null): array
    {
        $res = self::getById($reservationId);
        if (!$res) {
            return ['ok' => false, 'error' => 'Reservation not found.'];
        }
        $targetRoom = Database::fetch('SELECT * FROM physical_rooms WHERE id = ?', [$newPhysicalRoomId]);
        if (!$targetRoom) {
            return ['ok' => false, 'error' => 'Target room not found.'];
        }
        if (in_array($targetRoom['status'], ['maintenance', 'out_of_service', 'occupied'], true) && (int)$targetRoom['id'] !== (int)$res['physical_room_id']) {
            return ['ok' => false, 'error' => "Room {$targetRoom['room_number']} is currently {$targetRoom['status']}."];
        }

        // Verify no date conflict on target room
        $conflict = Database::fetch(
            "SELECT booking_ref FROM reservations
             WHERE physical_room_id = ? AND id != ?
               AND status IN ('pending','awaiting_payment','confirmed','checked_in')
               AND check_in_date < ? AND check_out_date > ? LIMIT 1",
            [$newPhysicalRoomId, $reservationId, $res['check_out_date'], $res['check_in_date']]
        );
        if ($conflict) {
            return ['ok' => false, 'error' => "Room {$targetRoom['room_number']} conflicts with booking {$conflict['booking_ref']}."];
        }

        Database::transaction(function () use ($res, $targetRoom, $reason, $adminId): void {
            $oldRoomId = $res['physical_room_id'];
            Database::update('reservations', [
                'physical_room_id' => $targetRoom['id'],
                'room_category_id' => $targetRoom['category_id'],
            ], 'id = ?', [$res['id']]);

            if ($res['status'] === 'checked_in') {
                if ($oldRoomId) {
                    Database::update('physical_rooms', ['status' => 'dirty'], 'id = ?', [$oldRoomId]);
                }
                Database::update('physical_rooms', ['status' => 'occupied'], 'id = ?', [$targetRoom['id']]);
            }

            Database::insert('reservation_history', [
                'reservation_id' => $res['id'],
                'action'         => 'room_transfer',
                'old_room_id'    => $oldRoomId,
                'new_room_id'    => $targetRoom['id'],
                'notes'          => $reason ?: "Transferred to Room {$targetRoom['room_number']}",
                'admin_id'       => $adminId,
            ]);
        });

        Logger::activity('room_transferred', 'reservation', $reservationId, "Transferred {$res['booking_ref']} to Room {$targetRoom['room_number']}", $adminId);
        return ['ok' => true];
    }

    public static function extendStay(int $reservationId, string $newCheckOut, ?int $adminId = null): array
    {
        $res = self::getById($reservationId);
        if (!$res || !valid_date($newCheckOut) || $newCheckOut <= $res['check_out_date']) {
            return ['ok' => false, 'error' => 'New check-out date must be after current check-out date.'];
        }

        // Verify physical room is free during extension window
        if (!empty($res['physical_room_id'])) {
            $conflict = Database::fetch(
                "SELECT booking_ref FROM reservations
                 WHERE physical_room_id = ? AND id != ?
                   AND status IN ('pending','awaiting_payment','confirmed','checked_in')
                   AND check_in_date < ? AND check_out_date > ? LIMIT 1",
                [$res['physical_room_id'], $reservationId, $newCheckOut, $res['check_out_date']]
            );
            if ($conflict) {
                return ['ok' => false, 'error' => "Cannot extend: Room {$res['room_number']} is booked by {$conflict['booking_ref']} during that period."];
            }
        }

        $category = Database::fetch('SELECT * FROM room_categories WHERE id = ?', [$res['room_category_id']]);
        $pricing = PricingEngine::calculate(
            $category,
            $res['check_in_date'],
            $newCheckOut,
            (int)$res['adults'],
            (int)$res['children'],
            (bool)$res['include_breakfast'],
            (bool)$res['late_checkout'],
            $res['promo_code']
        );
        if (!$pricing['ok']) {
            return ['ok' => false, 'error' => $pricing['error']];
        }

        $newBalance = max(0, $pricing['total_amount'] - (float)$res['amount_paid']);
        $payStatus = ((float)$res['amount_paid'] >= $pricing['total_amount'])
            ? 'fully_paid'
            : ((float)$res['amount_paid'] > 0 ? 'partially_paid' : 'unpaid');

        Database::update('reservations', [
            'check_out_date'      => $newCheckOut,
            'nights'              => $pricing['nights'],
            'nightly_rate'        => $pricing['avg_nightly_rate'],
            'rate_breakdown_json' => json_encode($pricing['breakdown']),
            'subtotal'            => $pricing['subtotal'],
            'discount_amount'     => $pricing['discount_amount'],
            'extra_charges'       => $pricing['extra_charges'],
            'tax_amount'          => $pricing['tax_amount'],
            'total_amount'        => $pricing['total_amount'],
            'balance_due'         => $newBalance,
            'payment_status'      => $payStatus,
        ], 'id = ?', [$reservationId]);

        Database::insert('reservation_history', [
            'reservation_id' => $reservationId,
            'action'         => 'stay_extended',
            'notes'          => "Extended check-out from {$res['check_out_date']} to {$newCheckOut} ({$pricing['nights']} nights)",
            'admin_id'       => $adminId,
        ]);

        Logger::activity('stay_extended', 'reservation', $reservationId, "Extended {$res['booking_ref']} to {$newCheckOut}", $adminId);
        return ['ok' => true];
    }
}
