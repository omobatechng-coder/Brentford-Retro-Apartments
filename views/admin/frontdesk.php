<div class="grid-3" style="margin-bottom:1.25rem;">
  <div class="kpi-card"><div class="kpi-label">Expected Arrivals Today</div><div class="kpi-value"><?= count($arrivals) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Expected Departures Today</div><div class="kpi-value"><?= count($departures) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Currently In-House</div><div class="kpi-value" style="color:var(--info);"><?= count($inHouse) ?></div></div>
</div>

<div class="grid-2">
  <!-- Daily Arrivals -->
  <div class="card">
    <div class="card-head"><h2>Daily Arrivals (<?= date('d M Y') ?>)</h2></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Ref &amp; Guest</th><th>Room</th><th>Balance</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (empty($arrivals)): ?>
            <tr><td colspan="4" style="color:var(--muted);text-align:center;padding:1.2rem;">No arrivals scheduled for today.</td></tr>
          <?php else: foreach ($arrivals as $a): ?>
            <tr>
              <td><a href="/admin?module=reservations&view_id=<?= (int)$a['id'] ?>"><strong><?= e($a['booking_ref']) ?></strong></a><br><?= e($a['guest_name']) ?> (<?= e($a['guest_phone']) ?>)</td>
              <td><?= e($a['category_name']) ?><br><small>Room <?= e($a['room_number'] ?: 'TBD') ?> · <span class="badge <?= status_badge_class($a['physical_room_status'] ?: 'clean_ready') ?>"><?= e(human_status($a['physical_room_status'] ?: 'clean_ready')) ?></span></small></td>
              <td><?= e(money($a['balance_due'])) ?></td>
              <td>
                <form method="post" action="/admin?module=frontdesk" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="quick_checkin">
                  <input type="hidden" name="reservation_id" value="<?= (int)$a['id'] ?>">
                  <button class="btn btn-sm btn-success" type="submit">Check In</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Daily Departures -->
  <div class="card">
    <div class="card-head"><h2>Daily Departures (<?= date('d M Y') ?>)</h2></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Ref &amp; Guest</th><th>Room</th><th>Balance</th><th>Action</th></tr></thead>
        <tbody>
          <?php if (empty($departures)): ?>
            <tr><td colspan="4" style="color:var(--muted);text-align:center;padding:1.2rem;">No check-outs due today.</td></tr>
          <?php else: foreach ($departures as $d): ?>
            <tr>
              <td><a href="/admin?module=reservations&view_id=<?= (int)$d['id'] ?>"><strong><?= e($d['booking_ref']) ?></strong></a><br><?= e($d['guest_name']) ?></td>
              <td>Room <?= e($d['room_number']) ?><br><small><?= e($d['category_name']) ?></small></td>
              <td style="color:<?= (float)$d['balance_due'] > 0 ? 'var(--danger)' : 'var(--success)' ?>;"><?= e(money($d['balance_due'])) ?></td>
              <td>
                <form method="post" action="/admin?module=frontdesk" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="quick_checkout">
                  <input type="hidden" name="reservation_id" value="<?= (int)$d['id'] ?>">
                  <button class="btn btn-sm btn-dark" type="submit">Check Out</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Currently In-House Guests with Transfer & Stay Extension -->
<div class="card">
  <div class="card-head"><h2>Currently Checked-In Guests (Room Transfers &amp; Stay Extensions)</h2></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Booking</th><th>Guest</th><th>Assigned Room</th><th>Stay Dates</th><th>Balance</th><th>Operations</th></tr></thead>
      <tbody>
        <?php if (empty($inHouse)): ?>
          <tr><td colspan="6" style="color:var(--muted);text-align:center;padding:1.4rem;">No guests are currently checked in.</td></tr>
        <?php else: foreach ($inHouse as $g): ?>
          <tr>
            <td><a href="/admin?module=reservations&view_id=<?= (int)$g['id'] ?>"><strong><?= e($g['booking_ref']) ?></strong></a></td>
            <td><?= e($g['guest_name']) ?><br><small><?= e($g['guest_phone']) ?></small></td>
            <td><strong>Room <?= e($g['room_number']) ?></strong><br><small><?= e($g['category_name']) ?></small></td>
            <td><?= e($g['check_in_date']) ?> &rarr; <?= e($g['check_out_date']) ?> (<?= (int)$g['nights'] ?>n)</td>
            <td style="color:<?= (float)$g['balance_due'] > 0 ? 'var(--danger)' : 'var(--success)' ?>;"><strong><?= e(money($g['balance_due'])) ?></strong></td>
            <td>
              <div style="display:flex;gap:.45rem;flex-wrap:wrap;align-items:center;">
                <form method="post" action="/admin?module=frontdesk" style="display:inline-flex;gap:.3rem;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="transfer_room">
                  <input type="hidden" name="reservation_id" value="<?= (int)$g['id'] ?>">
                  <select name="new_physical_room_id" style="padding:.28rem .4rem;font-size:.76rem;border:1px solid var(--line);border-radius:5px;">
                    <?php foreach ($allPhysicalRooms as $pr): if ((int)$pr['id'] === (int)$g['physical_room_id']) continue; ?>
                      <option value="<?= (int)$pr['id'] ?>">Room <?= e($pr['room_number']) ?> (<?= e($pr['status']) ?>)</option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-outline" type="submit">Transfer</button>
                </form>
                <form method="post" action="/admin?module=frontdesk" style="display:inline-flex;gap:.3rem;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="extend_stay">
                  <input type="hidden" name="reservation_id" value="<?= (int)$g['id'] ?>">
                  <input type="date" name="new_check_out" min="<?= e(date('Y-m-d', strtotime($g['check_out_date'] . ' +1 day'))) ?>" value="<?= e(date('Y-m-d', strtotime($g['check_out_date'] . ' +1 day'))) ?>" style="padding:.25rem .4rem;font-size:.76rem;border:1px solid var(--line);border-radius:5px;">
                  <button class="btn btn-sm btn-outline" type="submit">Extend</button>
                </form>
                <form method="post" action="/admin?module=frontdesk" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="quick_checkout">
                  <input type="hidden" name="reservation_id" value="<?= (int)$g['id'] ?>">
                  <button class="btn btn-sm btn-dark" type="submit">Check Out</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-2">
  <!-- Walk-In Guest Registration -->
  <div class="card">
    <div class="card-head"><h3>Register Walk-In Guest</h3></div>
    <form method="post" action="/admin?module=frontdesk">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="walkin_booking">
      <div class="form-row">
        <div class="field"><label>Guest Full Name</label><input type="text" name="full_name" required></div>
        <div class="field"><label>Phone / WhatsApp</label><input type="tel" name="phone" required></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Email (Optional)</label><input type="email" name="email"></div>
        <div class="field"><label>Suite Category</label>
          <select name="room_category_id" required>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?> (<?= e(money($c['base_rate'])) ?>/n)</option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-row">
        <div class="field"><label>Check-in</label><input type="date" name="check_in_date" value="<?= date('Y-m-d') ?>" required></div>
        <div class="field"><label>Check-out</label><input type="date" name="check_out_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Adults</label><input type="number" name="adults" min="1" max="4" value="1"></div>
        <div class="field"><label>Check-In Immediately?</label><select name="checkin_now"><option value="1">Yes - Check In Now</option><option value="0">Confirmed Only</option></select></div>
      </div>
      <div class="field"><label>Notes / Special Requests</label><input type="text" name="special_requests"></div>
      <button class="btn btn-primary" type="submit">Create Walk-In Reservation</button>
    </form>
  </div>

  <!-- Daily Operational Handover Notes -->
  <div class="card">
    <div class="card-head"><h3>Daily Operational &amp; Shift Handover Notes</h3></div>
    <form method="post" action="/admin?module=frontdesk" style="margin-bottom:1.1rem;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_note">
      <div class="form-row">
        <div class="field"><label>Shift</label>
          <select name="shift"><option value="morning">Morning</option><option value="afternoon">Afternoon</option><option value="night">Night</option><option value="all_day" selected>All Day</option></select>
        </div>
        <div class="field"><label>Category</label>
          <select name="category"><option value="handover">Shift Handover</option><option value="vip">VIP Arrival</option><option value="maintenance">Maintenance Alert</option><option value="general">General</option></select>
        </div>
      </div>
      <div class="field"><label>Operational Note</label><textarea name="content" rows="2" required placeholder="e.g., VIP guest arriving at 4:00 PM in Room 301..."></textarea></div>
      <button class="btn btn-dark btn-sm" type="submit">Post Note</button>
    </form>
    <?php foreach ($notes as $n): ?>
      <div style="padding:.65rem .8rem;background:var(--cream);border:1px solid var(--line);border-radius:7px;margin-bottom:.55rem;font-size:.84rem;">
        <div style="display:flex;justify-content:space-between;margin-bottom:.25rem;">
          <span class="badge badge-info"><?= e(human_status($n['category'])) ?> · <?= e(human_status($n['shift'])) ?></span>
          <small style="color:var(--muted);"><?= e($n['note_date']) ?> by <?= e($n['admin_name'] ?: 'Staff') ?></small>
        </div>
        <div><?= nl2br(e($n['content'])) ?></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
