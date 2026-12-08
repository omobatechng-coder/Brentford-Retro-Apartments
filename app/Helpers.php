<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function money(float|int|string|null $amount, bool $decimals = false): string
{
    $sym = Settings::get('currency_symbol', '₦');
    $val = (float)($amount ?? 0);
    return $sym . number_format($val, $decimals ? 2 : 0);
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . bin2hex(random_bytes(3));
}

function sanitize_phone(string $phone): string
{
    $clean = preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';
    if (str_starts_with($clean, '0') && strlen($clean) === 11) {
        return '+234' . substr($clean, 1);
    }
    if (str_starts_with($clean, '234') && !str_starts_with($clean, '+')) {
        return '+' . $clean;
    }
    return $clean;
}

function wa_digits(string $phone): string
{
    $norm = sanitize_phone($phone);
    return preg_replace('/[^0-9]/', '', $norm) ?? '';
}

function is_staging(): bool
{
    global $APP_CONFIG;
    return ($APP_CONFIG['app_env'] ?? '') === 'staging';
}

function app_url(string $path = ''): string
{
    global $APP_CONFIG;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    if (!empty($_SERVER['HTTP_HOST'])) {
        $base = $scheme . '://' . $_SERVER['HTTP_HOST'];
    } else {
        $base = rtrim($APP_CONFIG['app_url'] ?? 'http://localhost:8080', '/');
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        if (is_ajax_request()) {
            json_response(['ok' => false, 'error' => 'Security token expired. Please refresh and try again.'], 419);
        }
        flash('error', 'Security verification failed or session expired. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }
}

function is_ajax_request(): bool
{
    return (
        (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
        || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')
    );
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $list = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return $list;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function detect_device_type(): string
{
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (preg_match('/ipad|tablet|playbook|silk/', $ua)) {
        return 'tablet';
    }
    if (preg_match('/mobile|android|iphone|ipod|blackberry|opera mini/', $ua)) {
        return 'mobile';
    }
    return 'desktop';
}

function format_date_human(?string $date): string
{
    if (!$date) {
        return '—';
    }
    try {
        return (new DateTimeImmutable($date))->format('D, d M Y');
    } catch (Throwable) {
        return $date;
    }
}

function valid_date(string $d): bool
{
    $dt = DateTimeImmutable::createFromFormat('Y-m-d', $d);
    return $dt !== false && $dt->format('Y-m-d') === $d;
}

function status_badge_class(string $status): string
{
    return match ($status) {
        'confirmed', 'clean_ready', 'verified', 'fully_paid', 'completed', 'resolved', 'published', 'delivered', 'read', 'active' => 'badge-success',
        'checked_in', 'occupied', 'in_progress', 'deposit_paid', 'partially_paid', 'sent', 'replied' => 'badge-info',
        'pending', 'awaiting_payment', 'pending_verification', 'awaiting_inspection', 'dirty', 'cleaning', 'queued', 'prepared', 'new', 'in_review', 'reported', 'assigned' => 'badge-warning',
        'cancelled', 'no_show', 'failed', 'maintenance', 'out_of_service', 'unpaid', 'rejected', 'critical', 'urgent' => 'badge-danger',
        default => 'badge-neutral',
    };
}

function human_status(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

function safe_html(string $html): string
{
    // Strip dangerous script/iframe/event attributes while preserving editorial CMS HTML
    $html = preg_replace('#<(script|iframe|object|embed|form|style)[^>]*>.*?</\1>#is', '', $html) ?? '';
    $html = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';
    $html = preg_replace('/javascript\s*:/i', '', $html) ?? '';
    return $html;
}

function csv_download(string $filename, array $headers, array $rows): never
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Excel compatibility
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

function app_icon(string $key): string
{
    return match ($key) {
        'concierge' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 4a2 2 0 1 0 0 4m0-4v2m-8 11h16M5 17a7 7 0 0 1 14 0M3 20h18"/></svg>',
        'wifi' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12.55a11 11 0 0 1 14.08 0M1.42 9a16 16 0 0 1 21.16 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01"/></svg>',
        'cafe' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M17 8h1a4 4 0 1 1 0 8h-1M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V8zM6 2v3M10 2v3M14 2v3"/></svg>',
        'climate' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 2v20M2 12h20m-4.93-7.07L6.93 17.07m0-12.14 10.14 12.14"/></svg>',
        'parking' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><path d="M9 17V7h4a3 3 0 0 1 0 6H9"/></svg>',
        'housekeeping' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 3l1.9 5.8L20 11l-6.1 2.2L12 19l-1.9-5.8L4 11l6.1-2.2L12 3z"/></svg>',
        'power' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M13 2L3 14h7l-1 8 10-12h-7l1-8z"/></svg>',
        default => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 2.5"/></svg>',
    };
}
