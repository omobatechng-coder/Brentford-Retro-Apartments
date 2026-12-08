<?php
declare(strict_types=1);

class AnalyticsService
{
    /**
     * Record genuine public page view using a daily salted session hash (NDPA-friendly, no raw PII).
     */
    public static function trackVisit(string $pagePath): void
    {
        if (str_starts_with($pagePath, '/admin') || str_starts_with($pagePath, '/api')) {
            return;
        }
        try {
            $today = date('Y-m-d');
            $refHost = null;
            if (!empty($_SERVER['HTTP_REFERER'])) {
                $host = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST);
                if ($host && $host !== ($_SERVER['HTTP_HOST'] ?? '')) {
                    $refHost = substr((string)$host, 0, 150);
                }
            }
            $sessionHash = hash('sha256', $today . '|' . client_ip() . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? ''));
            Database::insert('visitor_analytics', [
                'visit_date'    => $today,
                'page_path'     => substr($pagePath, 0, 190),
                'referrer_host' => $refHost,
                'device_type'   => detect_device_type(),
                'session_hash'  => $sessionHash,
            ]);
        } catch (Throwable) {
            // Non-blocking
        }
    }

    /**
     * Real-time operational metrics for the Admin Dashboard Homepage (100% live DB, zero fake numbers).
     */
    public static function operationalOverview(): array
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $monthEnd   = date('Y-m-t');

        return [
            'today_arrivals'        => (int)Database::fetchColumn("SELECT COUNT(*) FROM reservations WHERE check_in_date = ? AND status IN ('pending','awaiting_payment','confirmed')", [$today], 0),
            'today_departures'      => (int)Database::fetchColumn("SELECT COUNT(*) FROM reservations WHERE check_out_date = ? AND status = 'checked_in'", [$today], 0),
            'currently_checked_in'  => (int)Database::fetchColumn("SELECT COUNT(*) FROM reservations WHERE status = 'checked_in'", [], 0),
            'total_physical_rooms'  => (int)Database::fetchColumn("SELECT COUNT(*) FROM physical_rooms", [], 0),
            'available_rooms'       => (int)Database::fetchColumn("SELECT COUNT(*) FROM physical_rooms WHERE status IN ('vacant','clean_ready') AND is_bookable = 1", [], 0),
            'occupied_rooms'        => (int)Database::fetchColumn("SELECT COUNT(*) FROM physical_rooms WHERE status = 'occupied'", [], 0),
            'dirty_rooms'           => (int)Database::fetchColumn("SELECT COUNT(*) FROM physical_rooms WHERE status IN ('dirty','cleaning','awaiting_inspection')", [], 0),
            'maintenance_rooms'     => (int)Database::fetchColumn("SELECT COUNT(*) FROM physical_rooms WHERE status IN ('maintenance','out_of_service')", [], 0),
            'pending_reservations'  => (int)Database::fetchColumn("SELECT COUNT(*) FROM reservations WHERE status IN ('pending','awaiting_payment')", [], 0),
            'confirmed_reservations'=> (int)Database::fetchColumn("SELECT COUNT(*) FROM reservations WHERE status = 'confirmed'", [], 0),
            'unpaid_bookings'       => (int)Database::fetchColumn("SELECT COUNT(*) FROM reservations WHERE status NOT IN ('cancelled','no_show') AND payment_status IN ('unpaid','deposit_paid','partially_paid')", [], 0),
            'outstanding_balances'  => (float)Database::fetchColumn("SELECT COALESCE(SUM(balance_due), 0) FROM reservations WHERE status NOT IN ('cancelled','no_show')", [], 0),
            'today_payments'        => (float)Database::fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'verified' AND payment_type != 'refund' AND DATE(paid_at) = ?", [$today], 0),
            'monthly_revenue'       => (float)Database::fetchColumn("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'verified' AND payment_type != 'refund' AND DATE(paid_at) BETWEEN ? AND ?", [$monthStart, $monthEnd], 0),
            'pending_payments_cnt'  => (int)Database::fetchColumn("SELECT COUNT(*) FROM payments WHERE status = 'pending_verification'", [], 0),
            'new_enquiries_cnt'     => (int)Database::fetchColumn("SELECT COUNT(*) FROM enquiries WHERE status = 'new'", [], 0),
            'open_complaints_cnt'   => (int)Database::fetchColumn("SELECT COUNT(*) FROM guest_feedback WHERE feedback_type = 'complaint' AND status IN ('new','in_review')", [], 0),
        ];
    }

    /**
     * Comprehensive Hospitality Financial & Occupancy Report for any date window.
     */
    public static function financialReport(string $startDate, string $endDate): array
    {
        $days = max(1, (int)(new DateTimeImmutable($startDate))->diff(new DateTimeImmutable($endDate))->days + 1);
        $totalRooms = max(1, (int)Database::fetchColumn('SELECT COUNT(*) FROM physical_rooms WHERE is_bookable = 1', [], 1));
        $availableRoomNights = $totalRooms * $days;

        // Verified payments in window
        $verifiedRevenue = (float)Database::fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'verified' AND payment_type != 'refund' AND DATE(paid_at) BETWEEN ? AND ?",
            [$startDate, $endDate],
            0
        );
        $refundsTotal = (float)Database::fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'refunded' AND payment_type = 'refund' AND DATE(paid_at) BETWEEN ? AND ?",
            [$startDate, $endDate],
            0
        );
        $depositsTotal = (float)Database::fetchColumn(
            "SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'verified' AND payment_type = 'deposit' AND DATE(paid_at) BETWEEN ? AND ?",
            [$startDate, $endDate],
            0
        );

        // Reservation revenue, nights sold, discounts, taxes for active/completed stays in period
        $stayAgg = Database::fetch(
            "SELECT COUNT(*) AS booking_count,
                    COALESCE(SUM(nights), 0) AS room_nights_sold,
                    COALESCE(SUM(subtotal), 0) AS gross_room_revenue,
                    COALESCE(SUM(discount_amount), 0) AS total_discounts,
                    COALESCE(SUM(tax_amount), 0) AS total_tax,
                    COALESCE(SUM(total_amount), 0) AS net_booked_revenue,
                    COALESCE(SUM(balance_due), 0) AS outstanding_balance
             FROM reservations
             WHERE status IN ('confirmed','checked_in','checked_out')
               AND check_in_date BETWEEN ? AND ?",
            [$startDate, $endDate]
        ) ?: [];

        $nightsSold = (int)($stayAgg['room_nights_sold'] ?? 0);
        $netBooked  = (float)($stayAgg['net_booked_revenue'] ?? 0);
        $occupancy  = round(($nightsSold / $availableRoomNights) * 100, 1);
        $adr        = $nightsSold > 0 ? round($netBooked / $nightsSold, 2) : 0.0;
        $revpar     = round($netBooked / $availableRoomNights, 2);

        $dailyRevenue = Database::fetchAll(
            "SELECT DATE(paid_at) AS pay_date, COUNT(*) AS tx_count, SUM(amount) AS total
             FROM payments
             WHERE status = 'verified' AND payment_type != 'refund' AND DATE(paid_at) BETWEEN ? AND ?
             GROUP BY DATE(paid_at) ORDER BY pay_date ASC",
            [$startDate, $endDate]
        );

        $byCategory = Database::fetchAll(
            "SELECT rc.name, COUNT(r.id) AS bookings, COALESCE(SUM(r.nights), 0) AS nights,
                    COALESCE(SUM(r.total_amount), 0) AS booked_revenue,
                    COALESCE(SUM(r.amount_paid), 0) AS collected_revenue
             FROM room_categories rc
             LEFT JOIN reservations r ON r.room_category_id = rc.id
                AND r.status IN ('confirmed','checked_in','checked_out')
                AND r.check_in_date BETWEEN ? AND ?
             GROUP BY rc.id, rc.name ORDER BY rc.sort_order ASC",
            [$startDate, $endDate]
        );

        $byGateway = Database::fetchAll(
            "SELECT gateway, status, COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total
             FROM payments
             WHERE DATE(paid_at) BETWEEN ? AND ?
             GROUP BY gateway, status ORDER BY gateway, status",
            [$startDate, $endDate]
        );

        $visitorSummary = Database::fetch(
            "SELECT COUNT(*) AS page_views, COUNT(DISTINCT session_hash) AS unique_visitors
             FROM visitor_analytics WHERE visit_date BETWEEN ? AND ?",
            [$startDate, $endDate]
        ) ?: ['page_views' => 0, 'unique_visitors' => 0];

        $topPages = Database::fetchAll(
            "SELECT page_path, COUNT(*) AS views, COUNT(DISTINCT session_hash) AS visitors
             FROM visitor_analytics WHERE visit_date BETWEEN ? AND ?
             GROUP BY page_path ORDER BY views DESC LIMIT 10",
            [$startDate, $endDate]
        );

        $devices = Database::fetchAll(
            "SELECT device_type, COUNT(*) AS views
             FROM visitor_analytics WHERE visit_date BETWEEN ? AND ?
             GROUP BY device_type",
            [$startDate, $endDate]
        );

        return [
            'start_date'            => $startDate,
            'end_date'              => $endDate,
            'days'                  => $days,
            'available_room_nights' => $availableRoomNights,
            'room_nights_sold'      => $nightsSold,
            'occupancy_percent'     => min(100.0, $occupancy),
            'adr'                   => $adr,
            'revpar'                => $revpar,
            'verified_revenue'      => $verifiedRevenue,
            'refunds_total'         => $refundsTotal,
            'net_collected'         => max(0.0, $verifiedRevenue - $refundsTotal),
            'deposits_total'        => $depositsTotal,
            'booking_count'         => (int)($stayAgg['booking_count'] ?? 0),
            'gross_room_revenue'    => (float)($stayAgg['gross_room_revenue'] ?? 0),
            'total_discounts'       => (float)($stayAgg['total_discounts'] ?? 0),
            'total_tax'             => (float)($stayAgg['total_tax'] ?? 0),
            'net_booked_revenue'    => $netBooked,
            'outstanding_balance'   => (float)($stayAgg['outstanding_balance'] ?? 0),
            'daily_revenue'         => $dailyRevenue,
            'by_category'           => $byCategory,
            'by_gateway'            => $byGateway,
            'visitors'              => $visitorSummary,
            'top_pages'             => $topPages,
            'devices'               => $devices,
        ];
    }
}
