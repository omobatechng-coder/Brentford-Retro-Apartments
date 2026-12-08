<?php if (!empty($selectedGuest)): ?>
<div class="card" style="border-color:var(--gold);">
  <div class="card-head">
    <h2>Guest Profile: <?= e($selectedGuest['full_name']) ?></h2>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
      <a class="btn btn-sm btn-outline" href="/admin?module=guests&export_ndpa=<?= (int)$selectedGuest['id'] ?>">NDPA Data Export (JSON)</a>
      <form method="post" action="/admin?module=guests" style="display:inline;" onsubmit="return confirm('Anonymize personal identifiers for this guest under NDPA 2023? Accounting totals remain intact.');">
        <?= csrf_field() ?><input type="hidden" name="action" value="anonymize_guest"><input type="hidden" name="guest_id" value="<?= (int)$selectedGuest['id'] ?>">
        <button class="btn btn-sm btn-danger" type="submit">NDPA Erasure / Anonymize</button>
      </form>
      <a class="btn btn-sm btn-dark" href="/admin?module=guests">Close</a>
    </div>
  </div>
  <div class="grid-2">
    <form method="post" action="/admin?module=guests">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_guest">
      <input type="hidden" name="id" value="<?= (int)$selectedGuest['id'] ?>">
      <div class="form-row">
        <div class="field"><label>Full Name</label><input type="text" name="full_name" value="<?= e($selectedGuest['full_name']) ?>" required></div>
        <div class="field"><label>Phone</label><input type="text" name="phone" value="<?= e($selectedGuest['phone']) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($selectedGuest['email'] ?? '') ?>"></div>
        <div class="field"><label>ID Type / Number</label><input type="text" name="id_number" value="<?= e($selectedGuest['id_number'] ?? '') ?>" placeholder="NIN / Passport"></div>
      </div>
      <div class="field"><label>Guest Preferences</label><textarea name="preferences" rows="2"><?= e($selectedGuest['preferences'] ?? '') ?></textarea></div>
      <div class="field"><label>Internal Notes</label><textarea name="notes" rows="2"><?= e($selectedGuest['notes'] ?? '') ?></textarea></div>
      <label style="display:flex;align-items:center;gap:.45rem;font-size:.82rem;margin-bottom:.75rem;">
        <input type="checkbox" name="vip_flag" value="1" <?= (int)$selectedGuest['vip_flag'] ? 'checked' : '' ?>> VIP Returning Guest
      </label>
      <button class="btn btn-primary btn-sm" type="submit">Save Guest Profile</button>
    </form>

    <div>
      <h4 style="margin-bottom:.65rem;">Reservation History (<?= count($guestBookings) ?>)</h4>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Ref</th><th>Suite / Room</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($guestBookings as $gb): ?>
              <tr>
                <td><a href="/admin?module=reservations&view_id=<?= (int)$gb['id'] ?>"><?= e($gb['booking_ref']) ?></a></td>
                <td><?= e($gb['category_name']) ?> (<?= e($gb['room_number'] ?: '—') ?>)</td>
                <td><?= e($gb['check_in_date']) ?> → <?= e($gb['check_out_date']) ?></td>
                <td><?= e(money($gb['total_amount'])) ?></td>
                <td><span class="badge <?= status_badge_class($gb['status']) ?>"><?= e(human_status($gb['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-head">
    <h2>Guest Database &amp; CRM (<?= count($guests) ?>)</h2>
    <form method="get" action="/admin" style="display:flex;gap:.45rem;">
      <input type="hidden" name="module" value="guests">
      <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search guest name, phone, email..." style="padding:.42rem .7rem;border:1px solid var(--line);border-radius:6px;">
      <button class="btn btn-sm btn-dark" type="submit">Search</button>
    </form>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Guest</th><th>Contact</th><th>Stays</th><th>Total Paid</th><th>Outstanding</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($guests)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:1.8rem;">No guest records yet. Guests are automatically added when reservations are created.</td></tr>
        <?php else: foreach ($guests as $g): ?>
          <tr>
            <td><strong><?= e($g['full_name']) ?></strong> <?= (int)$g['vip_flag'] ? '<span class="badge badge-warning">VIP</span>' : '' ?></td>
            <td><?= e($g['phone']) ?><br><small style="color:var(--muted);"><?= e($g['email'] ?: '—') ?></small></td>
            <td><?= (int)$g['stays_count'] ?></td>
            <td style="color:var(--success);"><?= e(money($g['total_spent'])) ?></td>
            <td style="color:<?= (float)$g['total_balance'] > 0 ? 'var(--danger)' : 'var(--muted)' ?>;"><?= e(money($g['total_balance'])) ?></td>
            <td>
              <a class="btn btn-sm btn-outline" href="/admin?module=guests&guest_id=<?= (int)$g['id'] ?>">Profile</a>
              <a class="btn btn-sm btn-whatsapp" href="https://wa.me/<?= e(wa_digits($g['whatsapp_number'] ?: $g['phone'])) ?>" target="_blank" rel="noopener">WhatsApp</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
