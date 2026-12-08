<?php
$ov = $overview;
$alerts = Settings::verificationAlerts();
?>
<?php if (!empty($alerts)): ?>
<div class="alert alert-warning">
  <strong>Pre-Launch Content &amp; Configuration Checklist (<?= count($alerts) ?> item<?= count($alerts) > 1 ? 's' : '' ?>):</strong>
  <ul style="margin:.45rem 0 0 1.2rem;font-size:.84rem;">
    <?php foreach ($alerts as $al): ?>
      <li><a href="<?= e($al['url']) ?>" style="color:inherit;text-decoration:underline;"><?= e($al['label']) ?></a></li>
    <?php endforeach; ?>
  </ul>
</div>
<?php endif; ?>

<div class="kpi-grid">
  <div class="kpi-card">
    <div class="kpi-label">Today's Arrivals</div>
    <div class="kpi-value"><?= (int)$ov['today_arrivals'] ?></div>
    <div class="kpi-sub"><a href="/admin?module=frontdesk">Open Front Desk &rarr;</a></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Today's Departures</div>
    <div class="kpi-value"><?= (int)$ov['today_departures'] ?></div>
    <div class="kpi-sub">Checked-in guests leaving today</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Guests Checked In</div>
    <div class="kpi-value"><?= (int)$ov['currently_checked_in'] ?></div>
    <div class="kpi-sub"><?= (int)$ov['occupied_rooms'] ?> / <?= (int)$ov['total_physical_rooms'] ?> rooms occupied</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Available Rooms</div>
    <div class="kpi-value" style="color:var(--success);"><?= (int)$ov['available_rooms'] ?></div>
    <div class="kpi-sub"><?= (int)$ov['dirty_rooms'] ?> cleaning · <?= (int)$ov['maintenance_rooms'] ?> maintenance</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Pending Reservations</div>
    <div class="kpi-value" style="color:var(--warning);"><?= (int)$ov['pending_reservations'] ?></div>
    <div class="kpi-sub"><?= (int)$ov['confirmed_reservations'] ?> confirmed upcoming</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Unpaid / Balance Due</div>
    <div class="kpi-value" style="color:var(--danger);"><?= e(money($ov['outstanding_balances'])) ?></div>
    <div class="kpi-sub"><?= (int)$ov['unpaid_bookings'] ?> booking(s) with balance</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Today's Verified Payments</div>
    <div class="kpi-value" style="color:var(--success);"><?= e(money($ov['today_payments'])) ?></div>
    <div class="kpi-sub"><?= (int)$ov['pending_payments_cnt'] ?> transfer(s) awaiting verification</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">This Month Revenue</div>
    <div class="kpi-value"><?= e(money($ov['monthly_revenue'])) ?></div>
    <div class="kpi-sub">Verified payments · <?= date('F Y') ?></div>
  </div>
</div>

<div class="grid-asymmetric">
  <div class="card">
    <div class="card-head">
      <h2>Recent Reservations</h2>
      <a class="btn btn-sm btn-outline" href="/admin?module=reservations">View All</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr><th>Reference</th><th>Guest</th><th>Suite / Room</th><th>Dates</th><th>Total / Bal</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentReservations)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:2rem;">No reservations recorded yet. Real bookings from the website or Front Desk appear here automatically.</td></tr>
          <?php else: foreach ($recentReservations as $r): ?>
            <tr>
              <td><a href="/admin?module=reservations&view_id=<?= (int)$r['id'] ?>"><strong><?= e($r['booking_ref']) ?></strong></a></td>
              <td><?= e($r['guest_name']) ?><br><small style="color:var(--muted);"><?= e($r['guest_phone']) ?></small></td>
              <td><?= e($r['category_name']) ?><br><small style="color:var(--muted);"><?= !empty($r['room_number']) ? 'Room ' . e($r['room_number']) : 'Unassigned' ?></small></td>
              <td><?= e($r['check_in_date']) ?><br><small style="color:var(--muted);">to <?= e($r['check_out_date']) ?> (<?= (int)$r['nights'] ?>n)</small></td>
              <td><?= e(money($r['total_amount'])) ?><br><small style="color:<?= (float)$r['balance_due'] > 0 ? 'var(--danger)' : 'var(--success)' ?>;">Bal: <?= e(money($r['balance_due'])) ?></small></td>
              <td><span class="badge <?= status_badge_class($r['status']) ?>"><?= e(human_status($r['status'])) ?></span></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-head">
        <h3>Room Inventory Status</h3>
        <a class="btn btn-sm btn-outline" href="/admin?module=housekeeping">Housekeeping</a>
      </div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:.65rem;">
        <?php foreach ($physicalRooms as $pr): ?>
          <div style="border:1px solid var(--line);border-radius:7px;padding:.6rem .75rem;background:var(--cream);">
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <strong>Room <?= e($pr['room_number']) ?></strong>
              <span class="badge <?= status_badge_class($pr['status']) ?>"><?= e(human_status($pr['status'])) ?></span>
            </div>
            <div style="font-size:.75rem;color:var(--muted);margin-top:.2rem;"><?= e($pr['category_name']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head">
        <h3>Recent Audit Activity</h3>
        <a class="btn btn-sm btn-outline" href="/admin?module=logs">All Logs</a>
      </div>
      <?php if (empty($recentLogs)): ?>
        <p style="color:var(--muted);font-size:.85rem;">No activity recorded yet.</p>
      <?php else: ?>
        <ul style="list-style:none;font-size:.82rem;">
          <?php foreach ($recentLogs as $lg): ?>
            <li style="padding:.48rem 0;border-bottom:1px solid #EFE8DC;">
              <strong><?= e($lg['admin_name'] ?: 'System') ?></strong> - <?= e($lg['details'] ?: $lg['action']) ?>
              <div style="color:var(--muted);font-size:.73rem;"><?= e($lg['created_at']) ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</div>
