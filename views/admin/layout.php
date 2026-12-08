<?php
$admin = Auth::user();
$hotelName = Settings::get('hotel_name', 'Brentford Retro Apartments');
$logoId = (int)Settings::get('logo_media_id', '10');
$pendingRes = (int)Database::fetchColumn("SELECT COUNT(*) FROM reservations WHERE status IN ('pending','awaiting_payment')", [], 0);
$dirtyRooms = (int)Database::fetchColumn("SELECT COUNT(*) FROM physical_rooms WHERE status IN ('dirty','cleaning','awaiting_inspection')", [], 0);
$openMaint  = (int)Database::fetchColumn("SELECT COUNT(*) FROM maintenance_tickets WHERE status != 'resolved'", [], 0);
$pendingPay = (int)Database::fetchColumn("SELECT COUNT(*) FROM payments WHERE status = 'pending_verification'", [], 0);
$newEnq     = (int)Database::fetchColumn("SELECT COUNT(*) FROM enquiries WHERE status = 'new'", [], 0);
$newFb      = (int)Database::fetchColumn("SELECT COUNT(*) FROM guest_feedback WHERE status = 'new'", [], 0);

$navGroups = [
    'Hotel Operations' => [
        ['dashboard', 'Overview', 'dashboard.view', 0],
        ['frontdesk', 'Front Desk Ops', 'frontdesk.manage', 0],
        ['reservations', 'Reservations', 'reservations.view', $pendingRes],
        ['calendar', 'Booking Calendar', 'calendar.view', 0],
        ['rooms', 'Rooms & Suites', 'rooms.view', 0],
        ['rates', 'Rates & Policies', 'rates.manage', 0],
        ['housekeeping', 'Housekeeping', 'housekeeping.manage', $dirtyRooms],
        ['maintenance', 'Maintenance', 'maintenance.manage', $openMaint],
        ['guests', 'Guest CRM', 'guests.view', 0],
    ],
    'Finance & Comms' => [
        ['payments', 'Payments', 'payments.manage', $pendingPay],
        ['invoices', 'Invoices & Receipts', 'invoices.manage', 0],
        ['whatsapp', 'WhatsApp Hub', 'whatsapp.manage', 0],
        ['communications', 'Communications', 'communications.manage', 0],
        ['analytics', 'Reports & Analytics', 'analytics.view', 0],
    ],
    'Website & Content' => [
        ['media', 'Media Library', 'media.manage', 0],
        ['homepage', 'Homepage & Hero', 'homepage.manage', 0],
        ['cms', 'Pages, Gallery & FAQs', 'cms.manage', 0],
        ['cafe', 'Café & Lounge', 'cafe.manage', 0],
        ['amenities', 'Amenities', 'amenities.manage', 0],
        ['offers', 'Special Offers', 'offers.manage', 0],
        ['feedback', 'Feedback & Reviews', 'feedback.manage', $newFb],
        ['enquiries', 'Website Enquiries', 'enquiries.manage', $newEnq],
        ['seo', 'SEO & Location', 'seo.manage', 0],
    ],
    'Administration' => [
        ['users', 'Admin Accounts & 2FA', 'dashboard.view', 0],
        ['logs', 'Activity & Error Logs', 'dashboard.view', 0],
        ['settings', 'System Settings', '*', 0],
        ['backups', 'Database Backups', '*', 0],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Administration') ?> - <?= e($hotelName) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="icon" href="<?= e(MediaManager::url($logoId, true)) ?>" type="image/jpeg">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('/assets/css/admin.css')) ?>">
</head>
<body>
<div class="admin-shell">
  <aside class="sidebar" id="adminSidebar">
    <div class="sidebar-brand">
      <img src="<?= e(MediaManager::url($logoId, false)) ?>" alt="<?= e($hotelName) ?> logo" width="54" height="40">
      <div>
        <strong>Brentford PMS</strong>
        <small>Hotel Operations</small>
      </div>
    </div>

    <?php foreach ($navGroups as $gLabel => $items):
      $visibleItems = array_filter($items, fn($it) => $it[2] === 'dashboard.view' || Auth::can($it[2]));
      if (!$visibleItems) continue;
    ?>
      <div class="nav-group">
        <div class="nav-group-label"><?= e($gLabel) ?></div>
        <?php foreach ($visibleItems as [$mod, $label, $perm, $badge]): ?>
          <a class="nav-item <?= ($module ?? '') === $mod ? 'active' : '' ?>" href="/admin?module=<?= e($mod) ?>">
            <span><?= e($label) ?></span>
            <?php if ($badge > 0): ?><span class="nav-count"><?= (int)$badge ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <div style="margin-top:auto;padding:1rem;border-top:1px solid rgba(194,155,56,.16);font-size:.8rem;">
      <div style="color:#fff;font-weight:500;"><?= e($admin['full_name']) ?></div>
      <div style="color:var(--gold-light);font-size:.73rem;margin-bottom:.65rem;"><?= e($admin['role_name']) ?></div>
      <div style="display:flex;gap:.5rem;">
        <a class="btn btn-sm btn-gold" href="/" target="_blank" style="flex:1;">Live Site</a>
        <a class="btn btn-sm btn-outline" href="/admin?module=logout" style="flex:1;background:transparent;color:#F6EFE2;border-color:rgba(246,239,226,.3);">Sign Out</a>
      </div>
    </div>
  </aside>

  <div class="admin-main">
    <header class="topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-label="Toggle menu">&#9776;</button>
        <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
      </div>
      <div class="topbar-right">
        <?php if (is_staging()): ?>
          <span class="badge badge-danger" style="font-size:.7rem;">STAGING PREVIEW · TEST DATA</span>
        <?php endif; ?>
        <span style="color:var(--muted);"><?= date('D, d M Y') ?></span>
        <a class="btn btn-sm btn-outline" href="/admin?module=frontdesk">Front Desk</a>
        <a class="btn btn-sm btn-primary" href="/admin?module=reservations">+ Walk-In / Booking</a>
      </div>
    </header>

    <div class="page-body">
      <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
      <?php endforeach; ?>
      <?= $content ?>
    </div>
  </div>
</div>
<script src="<?= e(asset_url('/assets/js/admin.js')) ?>" defer></script>
</body>
</html>
