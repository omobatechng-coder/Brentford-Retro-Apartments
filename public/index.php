<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

$rawRoute = (string)($_GET['route'] ?? '');
if ($rawRoute === '' && !empty($_SERVER['REQUEST_URI'])) {
    $reqPath = (string)(parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
    $reqPath = trim($reqPath, '/');
    if (str_starts_with($reqPath, 'public/')) {
        $reqPath = substr($reqPath, 7);
    }
    if ($reqPath !== '' && $reqPath !== 'index.php' && $reqPath !== 'public') {
        $rawRoute = $reqPath;
    }
}
$route = trim($rawRoute, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// --- Technical SEO: Dynamic XML Sitemap ---
if ($route === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $staticPaths = ['', 'about', 'rooms', 'reservations', 'amenities', 'cafe', 'gallery', 'location', 'contact', 'privacy-policy', 'terms'];
    $rooms = Database::fetchAll('SELECT slug, updated_at FROM room_categories WHERE is_published = 1 ORDER BY sort_order ASC');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($staticPaths as $p) {
        $loc = app_url($p);
        $prio = $p === '' ? '1.0' : ($p === 'rooms' || $p === 'reservations' ? '0.9' : '0.8');
        echo "  <url><loc>" . e($loc) . "</loc><changefreq>weekly</changefreq><priority>{$prio}</priority></url>\n";
    }
    foreach ($rooms as $r) {
        $loc = app_url('rooms/' . $r['slug']);
        $lastmod = date('Y-m-d', strtotime($r['updated_at'] ?: 'now'));
        echo "  <url><loc>" . e($loc) . "</loc><lastmod>{$lastmod}</lastmod><changefreq>weekly</changefreq><priority>0.9</priority></url>\n";
    }
    echo "</urlset>";
    exit;
}

// --- Health Check Endpoint (Verifies PHP + MySQL Connectivity) ---
if ($route === 'healthz') {
    try {
        $dbOk = (int)Database::fetchColumn('SELECT 1', [], 0) === 1;
        json_response([
            'ok'          => $dbOk,
            'database'    => $dbOk ? 'connected' : 'error',
            'environment' => $APP_CONFIG['app_env'] ?? 'production',
            'timestamp'   => date('c'),
        ], $dbOk ? 200 : 503);
    } catch (Throwable $e) {
        json_response(['ok' => false, 'database' => 'error'], 503);
    }
}

// --- Technical SEO: Robots.txt ---
if ($route === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    if (is_staging()) {
        echo "User-agent: *\nDisallow: /\n";
        exit;
    }
    echo "User-agent: *\n";
    echo "Allow: /\n";
    echo "Disallow: /admin\n";
    echo "Disallow: /admin/\n";
    echo "Disallow: /api/\n";
    echo "Disallow: /setup.php\n\n";
    echo "Sitemap: " . app_url('sitemap.xml') . "\n";
    exit;
}

// --- Live Availability & Pricing Quote API ---
if ($route === 'api/quote') {
    ReservationEngine::expireStaleHolds();
    $catId = (int)($_GET['category_id'] ?? 0);
    $checkIn = (string)($_GET['check_in'] ?? '');
    $checkOut = (string)($_GET['check_out'] ?? '');
    $adults = max(1, (int)($_GET['adults'] ?? 1));
    $children = max(0, (int)($_GET['children'] ?? 0));
    $breakfast = ($_GET['include_breakfast'] ?? '0') === '1';
    $lateCo = ($_GET['late_checkout'] ?? '0') === '1';

    $cat = Database::fetch('SELECT * FROM room_categories WHERE id = ? AND is_published = 1', [$catId]);
    if (!$cat) {
        json_response(['ok' => false, 'error' => 'Suite category not found.'], 404);
    }
    if (!valid_date($checkIn) || !valid_date($checkOut) || $checkOut <= $checkIn) {
        json_response(['ok' => false, 'error' => 'Check-out date must be after check-in date.']);
    }
    if ($checkIn < date('Y-m-d')) {
        json_response(['ok' => false, 'error' => 'Check-in date cannot be in the past.']);
    }
    $pricing = PricingEngine::calculate($cat, $checkIn, $checkOut, $adults, $children, $breakfast, $lateCo, '');
    if (!$pricing['ok']) {
        json_response($pricing);
    }
    $units = ReservationEngine::findAvailablePhysicalRooms($catId, $checkIn, $checkOut);
    json_response([
        'ok'                    => true,
        'available'             => count($units) > 0,
        'nights'                => $pricing['nights'],
        'avg_nightly_formatted' => money($pricing['avg_nightly_rate']),
        'subtotal_formatted'    => money($pricing['subtotal']),
        'extra_charges'         => $pricing['extra_charges'],
        'extra_formatted'       => money($pricing['extra_charges']),
        'tax_amount'            => $pricing['tax_amount'],
        'tax_formatted'         => money($pricing['tax_amount']),
        'total_amount'          => $pricing['total_amount'],
        'total_formatted'       => money($pricing['total_amount']),
    ]);
}

// --- Webhooks: WhatsApp Business Cloud API, Paystack, Flutterwave ---
if ($route === 'api/webhook/whatsapp') {
    if ($method === 'GET') {
        $mode = (string)($_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '');
        $token = (string)($_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '');
        $challenge = (string)($_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '');
        if ($mode === 'subscribe' && hash_equals(Settings::get('whatsapp_webhook_verify_token', ''), $token)) {
            echo $challenge;
            exit;
        }
        http_response_code(403);
        echo 'Verification failed';
        exit;
    }
    $payload = json_decode((string)file_get_contents('php://input'), true) ?: [];
    json_response(['ok' => true] + WhatsAppService::handleWebhook($payload));
}

if ($route === 'api/webhook/paystack' && $method === 'POST') {
    $raw = (string)file_get_contents('php://input');
    $sig = (string)($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '');
    $res = PaymentService::handlePaystackWebhook($raw, $sig);
    json_response($res, $res['status'] ?? 200);
}

if ($route === 'api/webhook/flutterwave' && $method === 'POST') {
    $raw = (string)file_get_contents('php://input');
    $hash = (string)($_SERVER['HTTP_VERIF_HASH'] ?? '');
    $res = PaymentService::handleFlutterwaveWebhook($raw, $hash);
    json_response($res, $res['status'] ?? 200);
}

// --- POST Handlers (Booking & Enquiries) ---
if ($method === 'POST') {
    verify_csrf();

    if ($route === 'reservations' || str_starts_with($route, 'rooms/')) {
        // Simple honeypot spam guard
        if (!empty($_POST['website_hp'])) {
            flash('error', 'Submission blocked.');
            redirect('/reservations');
        }
        $_POST['promo_code'] = '';
        $created = ReservationEngine::createReservation($_POST, null);
        if ($created['ok']) {
            $ref = $created['reservation']['booking_ref'];
            $_SESSION['last_booking_wa_url_' . $ref] = $created['whatsapp_url'];
            $_SESSION['auto_open_whatsapp_' . $ref] = true;
            // Attempt optional guest email confirmation if email supplied and SMTP enabled
            if (!empty($created['reservation']['guest_email']) && Settings::get('smtp_enabled', '0') === '1') {
                Mailer::send(
                    $created['reservation']['guest_email'],
                    'Reservation Received - ' . $ref . ' | ' . Settings::get('hotel_name', 'Brentford Retro Apartments'),
                    WhatsAppService::renderTemplate('new_reservation', $created['reservation']),
                    (int)$created['reservation']['id'],
                    (int)$created['reservation']['guest_id']
                );
            }
            flash('success', "Reservation {$ref} has been saved! Opening WhatsApp with your pre-filled booking request.");
            redirect('/booking/' . rawurlencode($ref));
        }
        flash('error', $created['error']);
        redirect($_SERVER['HTTP_REFERER'] ?? '/reservations');
    }

    if ($route === 'contact') {
        if (!empty($_POST['website_hp'])) {
            redirect('/contact');
        }
        $name = trim((string)($_POST['full_name'] ?? ''));
        $phone = sanitize_phone((string)($_POST['phone'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? 'General Enquiry'));
        $message = trim((string)($_POST['message'] ?? ''));
        if ($name === '' || $phone === '' || $message === '') {
            flash('error', 'Please provide your name, phone number, and message.');
            redirect('/contact');
        }
        Database::insert('enquiries', [
            'full_name'   => $name,
            'email'       => $email !== '' ? $email : null,
            'phone'       => $phone,
            'subject'     => $subject,
            'message'     => $message,
            'source_page' => '/contact',
            'status'      => 'new',
        ]);
        flash('success', 'Thank you! Your enquiry has been received by our front desk team. We will respond promptly.');
        redirect('/contact');
    }
}

// --- Track Real Public Page Visit ---
AnalyticsService::trackVisit('/' . $route);

// --- Helper to render public view inside layout ---
function render_public(string $viewFile, array $data = []): never
{
    extract($data, EXTR_SKIP);
    $flashes = pull_flashes();
    ob_start();
    require VIEWS_PATH . '/public/' . $viewFile;
    $content = (string)ob_get_clean();
    require VIEWS_PATH . '/public/layout.php';
    exit;
}

// --- Public Page Routing ---
if ($route === '' || $route === 'home') {
    $heroSlides = Database::fetchAll('SELECT * FROM hero_slides WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    $heroBackgrounds = [];
    $seenHeroMedia = [];
    foreach ($heroSlides as $hs) {
        $mid = (int)$hs['media_id'];
        if ($mid > 0 && empty($seenHeroMedia[$mid])) {
            $seenHeroMedia[$mid] = true;
            $heroBackgrounds[] = [
                'media_id' => $mid,
                'alt'      => (string)($hs['headline'] ?: 'Brentford Retro Apartments'),
            ];
        }
    }
    // Dynamically include every additional uploaded real photo so uploading more photos automatically enriches the Hero rotation
    $extraHeroMedia = Database::fetchAll(
        "SELECT id, title, alt_text FROM media_library
         WHERE is_visible = 1
           AND section_tag IN ('hero', 'rooms', 'cafe', 'reception', 'gallery', 'general')
         ORDER BY sort_order ASC, id ASC"
    );
    foreach ($extraHeroMedia as $em) {
        $mid = (int)$em['id'];
        if (empty($seenHeroMedia[$mid])) {
            $seenHeroMedia[$mid] = true;
            $heroBackgrounds[] = [
                'media_id' => $mid,
                'alt'      => (string)($em['alt_text'] ?: $em['title'] ?: 'Brentford Retro Apartments'),
            ];
        }
    }

    $sections   = Database::fetchAll('SELECT * FROM homepage_sections WHERE is_published = 1 ORDER BY sort_order ASC, id ASC');
    $rooms      = Database::fetchAll('SELECT * FROM room_categories WHERE is_published = 1 ORDER BY sort_order ASC, id ASC');
    $amenities  = Database::fetchAll('SELECT * FROM amenities WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    $gallery    = Database::fetchAll(
        'SELECT g.*, m.title, m.alt_text, m.filename FROM gallery_items g
         JOIN media_library m ON m.id = g.media_id
         WHERE g.is_visible = 1 AND m.is_visible = 1
         ORDER BY g.is_featured DESC, g.sort_order ASC LIMIT 6'
    );

    render_public('home.php', [
        'pageKey'         => 'home',
        'seo'             => Settings::seo('home'),
        'heroSlides'      => $heroSlides,
        'heroBackgrounds' => $heroBackgrounds,
        'sections'        => $sections,
        'rooms'           => $rooms,
        'amenities'       => $amenities,
        'gallery'         => $gallery,
    ]);
}

if ($route === 'about') {
    $page = Settings::page('about');
    render_public('about.php', [
        'pageKey' => 'about',
        'seo'     => Settings::seo('about'),
        'page'    => $page,
    ]);
}

if ($route === 'rooms') {
    $checkIn  = (string)($_GET['check_in'] ?? '');
    $checkOut = (string)($_GET['check_out'] ?? '');
    $adults   = max(1, (int)($_GET['adults'] ?? 1));
    $children = max(0, (int)($_GET['children'] ?? 0));
    $searchResult = null;

    if ($checkIn !== '' && $checkOut !== '') {
        $searchResult = ReservationEngine::searchAvailability($checkIn, $checkOut, $adults, $children);
    }
    $rooms = Database::fetchAll('SELECT * FROM room_categories WHERE is_published = 1 ORDER BY sort_order ASC, id ASC');
    foreach ($rooms as &$r) {
        $r['unit_count'] = (int)Database::fetchColumn(
            "SELECT COUNT(*) FROM physical_rooms WHERE category_id = ? AND is_bookable = 1 AND status NOT IN ('maintenance','out_of_service')",
            [$r['id']],
            0
        );
    }
    unset($r);

    render_public('rooms.php', [
        'pageKey'      => 'rooms',
        'seo'          => Settings::seo('rooms'),
        'rooms'        => $rooms,
        'searchResult' => $searchResult,
        'checkIn'      => $checkIn,
        'checkOut'     => $checkOut,
        'adults'       => $adults,
        'children'     => $children,
    ]);
}

if (preg_match('#^rooms/([a-z0-9-]+)$#i', $route, $m)) {
    $room = Database::fetch('SELECT * FROM room_categories WHERE slug = ? AND is_published = 1', [$m[1]]);
    if (!$room) {
        http_response_code(404);
        render_public('404.php', ['pageKey' => '404', 'seo' => ['meta_title' => 'Suite Not Found | ' . Settings::get('hotel_name'), 'meta_description' => '', 'canonical_path' => '/' . $route, 'robots_directive' => 'noindex']]);
    }
    $photos = Database::fetchAll(
        'SELECT m.*, rp.is_primary FROM room_photos rp JOIN media_library m ON m.id = rp.media_id
         WHERE rp.category_id = ? AND m.is_visible = 1 ORDER BY rp.is_primary DESC, rp.sort_order ASC',
        [$room['id']]
    );
    $otherRooms = Database::fetchAll('SELECT * FROM room_categories WHERE is_published = 1 AND id != ? ORDER BY sort_order ASC', [$room['id']]);
    $seo = [
        'meta_title'       => $room['name'] . ' - ' . money($room['base_rate']) . '/night | ' . Settings::get('hotel_name', 'Brentford Retro Apartments'),
        'meta_description' => $room['short_description'],
        'canonical_path'   => '/rooms/' . $room['slug'],
        'og_title'         => $room['name'] . ' - ' . Settings::get('hotel_name'),
        'og_description'   => $room['short_description'],
        'og_media_id'      => $room['primary_media_id'],
        'robots_directive' => 'index, follow',
        'schema_type'      => 'HotelRoom',
    ];
    render_public('room-detail.php', [
        'pageKey'    => 'room-detail',
        'seo'        => $seo,
        'room'       => $room,
        'photos'     => $photos,
        'otherRooms' => $otherRooms,
    ]);
}

if ($route === 'reservations') {
    $checkIn  = (string)($_GET['check_in'] ?? date('Y-m-d', strtotime('+1 day')));
    $checkOut = (string)($_GET['check_out'] ?? date('Y-m-d', strtotime('+2 days')));
    $adults   = max(1, (int)($_GET['adults'] ?? 1));
    $children = max(0, (int)($_GET['children'] ?? 0));
    $selectedCatId = (int)($_GET['suite'] ?? 0);

    $search = ReservationEngine::searchAvailability($checkIn, $checkOut, $adults, $children, false, false, '');
    render_public('reservations.php', [
        'pageKey'       => 'reservations',
        'seo'           => Settings::seo('reservations'),
        'checkIn'       => $checkIn,
        'checkOut'      => $checkOut,
        'adults'        => $adults,
        'children'      => $children,
        'selectedCatId' => $selectedCatId,
        'search'        => $search,
    ]);
}

if (preg_match('#^booking/([A-Z0-9-]+)$#i', $route, $m)) {
    $booking = ReservationEngine::getByRef(strtoupper($m[1]));
    if (!$booking) {
        http_response_code(404);
        render_public('404.php', ['pageKey' => '404', 'seo' => ['meta_title' => 'Booking Not Found', 'meta_description' => '', 'canonical_path' => '/' . $route, 'robots_directive' => 'noindex']]);
    }
    $waUrl = $_SESSION['last_booking_wa_url_' . $booking['booking_ref']]
        ?? WhatsAppService::clickToChatUrl(
            Settings::get('whatsapp_number', '+2348121016655'),
            WhatsAppService::renderTemplate('new_reservation', $booking)
        );
    $waPreview = WhatsAppService::renderTemplate('new_reservation', $booking);
    $autoFlagKey = 'auto_open_whatsapp_' . $booking['booking_ref'];
    $autoOpenWhatsApp = !empty($_SESSION[$autoFlagKey]);
    unset($_SESSION[$autoFlagKey]);
    render_public('booking-confirmation.php', [
        'pageKey'          => 'booking-confirmation',
        'seo'              => ['meta_title' => 'Reservation ' . $booking['booking_ref'] . ' | ' . Settings::get('hotel_name'), 'meta_description' => 'Reservation confirmation details', 'canonical_path' => '/booking/' . $booking['booking_ref'], 'robots_directive' => 'noindex, nofollow'],
        'booking'          => $booking,
        'waUrl'            => $waUrl,
        'waPreview'        => $waPreview,
        'autoOpenWhatsApp' => $autoOpenWhatsApp,
    ]);
}

if ($route === 'amenities') {
    $amenities = Database::fetchAll('SELECT * FROM amenities WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');
    render_public('amenities.php', ['pageKey' => 'amenities', 'seo' => Settings::seo('amenities'), 'amenities' => $amenities]);
}

if ($route === 'cafe') {
    $categories = Database::fetchAll('SELECT * FROM cafe_categories WHERE is_active = 1 ORDER BY sort_order ASC');
    $items = Database::fetchAll('SELECT * FROM cafe_items WHERE is_available = 1 ORDER BY is_daily_special DESC, sort_order ASC, id ASC');
    $cafePhotos = Database::fetchAll("SELECT * FROM media_library WHERE section_tag = 'cafe' AND is_visible = 1 ORDER BY sort_order ASC, id ASC");
    $byCat = [];
    foreach ($items as $it) {
        $byCat[(int)$it['category_id']][] = $it;
    }
    $specials = array_values(array_filter($items, fn($i) => (int)$i['is_daily_special'] === 1));
    render_public('cafe.php', [
        'pageKey'    => 'cafe',
        'seo'        => Settings::seo('cafe'),
        'categories' => $categories,
        'byCat'      => $byCat,
        'specials'   => $specials,
        'cafePhotos' => $cafePhotos,
    ]);
}

if ($route === 'gallery') {
    $items = Database::fetchAll(
        'SELECT g.*, m.title, m.alt_text, m.filename FROM gallery_items g
         JOIN media_library m ON m.id = g.media_id
         WHERE g.is_visible = 1 AND m.is_visible = 1
         ORDER BY g.sort_order ASC, g.id ASC'
    );
    render_public('gallery.php', ['pageKey' => 'gallery', 'seo' => Settings::seo('gallery'), 'items' => $items]);
}

if ($route === 'location') {
    render_public('location.php', ['pageKey' => 'location', 'seo' => Settings::seo('location')]);
}

if ($route === 'contact') {
    render_public('contact.php', ['pageKey' => 'contact', 'seo' => Settings::seo('contact')]);
}

if ($route === 'privacy-policy' || $route === 'terms') {
    $page = Settings::page($route);
    render_public('legal.php', ['pageKey' => $route, 'seo' => Settings::seo($route), 'page' => $page]);
}

// Custom 404
http_response_code(404);
render_public('404.php', [
    'pageKey' => '404',
    'seo'     => [
        'meta_title'       => 'Page Not Found | ' . Settings::get('hotel_name', 'Brentford Retro Apartments'),
        'meta_description' => 'The requested page could not be found.',
        'canonical_path'   => '/' . $route,
        'robots_directive' => 'noindex, nofollow',
    ],
]);
