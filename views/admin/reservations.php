<?php if (!empty($detail)): ?>
<div class="card" style="border-color:var(--gold);">
  <div class="card-head">
    <div>
      <h2>Booking <?= e($detail['booking_ref']) ?> — <?= e($detail['guest_name']) ?></h2>
      <small style="color:var(--muted);">Source: <?= e(human_status($detail['source'])) ?> · Created <?= e($detail['created_at']) ?></small>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
      <a class="btn btn-sm btn-outline" href="/admin?module=reservations">Close Inspector</a>
      <form method="post" action="/admin?module=invoices" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="issue_invoice">
        <input type="hidden" name="reservation_id" value="<?= (int)$detail['id'] ?>">
        <button class="btn btn-sm btn-dark" type="submit">Issue Printable Invoice</button>
      </form>
    </div>
  </div>

  <div class="grid-3" style="margin-bottom:1.2rem;font-size:.88rem;">
    <div style="background:var(--cream);padding:1rem;border-radius:8px;border:1px solid var(--line);">
      <strong style="display:block;margin-bottom:.4rem;color:var(--burgundy);">Guest Details</strong>
      <?= e($detail['guest_name']) ?><br>
      Phone: <?= e($detail['guest_phone']) ?><br>
      Email: <?= e($detail['guest_email'] ?: 'Not provided') ?><br>
      Requests: <em><?= e($detail['special_requests'] ?: 'None') ?></em>
    </div>
    <div style="background:var(--cream);padding:1rem;border-radius:8px;border:1px solid var(--line);">
      <strong style="display:block;margin-bottom:.4rem;color:var(--burgundy);">Stay &amp; Room Allocation</strong>
      Suite: <strong><?= e($detail['category_name']) ?></strong><br>
      Physical Room: <strong><?= !empty($detail['room_number']) ? 'Room ' . e($detail['room_number']) : 'Unassigned' ?></strong><br>
      Check-in: <?= e($detail['check_in_date']) ?> · Check-out: <?= e($detail['check_out_date']) ?> (<?= (int)$detail['nights'] ?>n)<br>
      Status: <span class="badge <?= status_badge_class($detail['status']) ?>"><?= e(human_status($detail['status'])) ?></span>
    </div>
    <div style="background:var(--cream);padding:1rem;border-radius:8px;border:1px solid var(--line);">
      <strong style="display:block;margin-bottom:.4rem;color:var(--burgundy);">Financial Summary</strong>
      Subtotal: <?= e(money($detail['subtotal'])) ?> · Discount: <?= e(money($detail['discount_amount'])) ?><br>
      Total: <strong><?= e(money($detail['total_amount'])) ?></strong><br>
      Verified Paid: <strong style="color:var(--success);"><?= e(money($detail['amount_paid'])) ?></strong><br>
      Balance Due: <strong style="color:var(--danger);"><?= e(money($detail['balance_due'])) ?></strong>
      (<span class="badge <?= status_badge_class($detail['payment_status']) ?>"><?= e(human_status($detail['payment_status'])) ?></span>)
    </div>
  </div>

  <div class="grid-2">
    <!-- Status & Room Allocation Controls -->
    <div>
      <form method="post" action="/admin?module=reservations" style="margin-bottom:1rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_status">
        <input type="hidden" name="reservation_id" value="<?= (int)$detail['id'] ?>">
        <div class="form-row">
          <div class="field"><label>Update Booking Status</label>
            <select name="status">
              <?php foreach (['pending','awaiting_payment','confirmed','checked_in','checked_out','cancelled','no_show'] as $st): ?>
                <option value="<?= e($st) ?>" <?= $detail['status'] === $st ? 'selected' : '' ?>><?= e(human_status($st)) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field"><label>Note / Reason</label><input type="text" name="notes" placeholder="Optional note"></div>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Update Status</button>
      </form>

      <form method="post" action="/admin?module=reservations">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="record_quick_payment">
        <input type="hidden" name="reservation_id" value="<?= (int)$detail['id'] ?>">
        <h4 style="font-size:.95rem;margin-bottom:.55rem;">Record Payment Against Booking</h4>
        <div class="form-row">
          <div class="field"><label>Amount (₦)</label><input type="number" step="0.01" name="amount" value="<?= e((string)$detail['balance_due']) ?>" required></div>
          <div class="field"><label>Method</label>
            <select name="gateway">
              <option value="bank_transfer">Bank Transfer</option>
              <option value="pos">POS Terminal</option>
              <option value="cash">Cash at Reception</option>
              <option value="manual_refund">Refund</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="field"><label>Type</label>
            <select name="payment_type">
              <option value="deposit">Deposit</option>
              <option value="part_payment">Part Payment</option>
              <option value="full_payment">Full Payment</option>
              <option value="balance">Balance</option>
              <option value="refund">Refund</option>
            </select>
          </div>
          <div class="field"><label>Transfer / Receipt Ref</label><input type="text" name="gateway_reference" placeholder="Bank ref / teller no"></div>
        </div>
        <label style="display:flex;align-items:center;gap:.45rem;font-size:.82rem;margin-bottom:.6rem;">
          <input type="checkbox" name="verify_now" value="1"> I have verified receipt of funds (marks payment verified immediately)
        </label>
        <button class="btn btn-success btn-sm" type="submit">Record Payment</button>
      </form>
    </div>

    <!-- WhatsApp Quick Actions & History -->
    <div>
      <h4 style="font-size:.95rem;margin-bottom:.65rem;">WhatsApp Guest Communications</h4>
      <div style="display:flex;gap:.45rem;flex-wrap:wrap;margin-bottom:1rem;">
        <?php foreach ([
            'payment_instructions' => 'Send Payment Instructions',
            'booking_confirmed'    => 'Send Confirmation',
            'payment_reminder'     => 'Send Payment Reminder',
            'arrival_reminder'     => 'Send Arrival Reminder',
            'cancellation_notice'  => 'Send Cancellation',
        ] as $tplKey => $btnLabel):
            $msg = WhatsAppService::renderTemplate($tplKey, $detail);
            $url = WhatsAppService::clickToChatUrl($detail['guest_whatsapp'] ?: $detail['guest_phone'], $msg);
        ?>
          <a class="btn btn-sm btn-whatsapp" href="<?= e($url) ?>" target="_blank" rel="noopener"><?= e($btnLabel) ?></a>
        <?php endforeach; ?>
      </div>

      <h4 style="font-size:.95rem;margin-bottom:.5rem;">Booking History Trail</h4>
      <ul style="list-style:none;font-size:.8rem;max-height:190px;overflow-y:auto;">
        <?php foreach ($detailHistory as $h): ?>
          <li style="padding:.4rem 0;border-bottom:1px solid #EFE8DC;">
            <strong><?= e(human_status($h['action'])) ?></strong>
            <?php if ($h['new_status']): ?> (<?= e($h['old_status'] ?: '—') ?> &rarr; <?= e($h['new_status']) ?>)<?php endif; ?>
            <?php if ($h['notes']): ?> — <?= e($h['notes']) ?><?php endif; ?>
            <div style="color:var(--muted);font-size:.73rem;"><?= e($h['created_at']) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-head">
    <h2>All Reservations (<?= count($reservations) ?>)</h2>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
      <form method="get" action="/admin" style="display:flex;gap:.45rem;flex-wrap:wrap;">
        <input type="hidden" name="module" value="reservations">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Search ref, name, phone..." style="padding:.42rem .7rem;border:1px solid var(--line);border-radius:6px;font-size:.82rem;">
        <select name="status" style="padding:.42rem .6rem;border:1px solid var(--line);border-radius:6px;font-size:.82rem;">
          <option value="">All Statuses</option>
          <?php foreach (['pending','awaiting_payment','confirmed','checked_in','checked_out','cancelled','no_show'] as $st): ?>
            <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e(human_status($st)) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-dark" type="submit">Filter</button>
      </form>
      <form method="post" action="/admin?module=reservations" style="display:inline;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="expire_holds">
        <button class="btn btn-sm btn-outline" type="submit">Expire Stale Holds</button>
      </form>
    </div>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Booking Ref</th><th>Guest</th><th>Suite &amp; Room</th><th>Check-in / Out</th><th>Total / Paid / Bal</th><th>Status</th><th>Payment</th><th>Manage</th></tr></thead>
      <tbody>
        <?php if (empty($reservations)): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:1.8rem;">No matching reservations found.</td></tr>
        <?php else: foreach ($reservations as $r): ?>
          <tr>
            <td><strong><?= e($r['booking_ref']) ?></strong><br><small style="color:var(--muted);"><?= e($r['source']) ?></small></td>
            <td><?= e($r['guest_name']) ?><br><small style="color:var(--muted);"><?= e($r['guest_phone']) ?></small></td>
            <td><?= e($r['category_name']) ?><br><small>Room <?= e($r['room_number'] ?: 'TBD') ?></small></td>
            <td><?= e($r['check_in_date']) ?> &rarr; <?= e($r['check_out_date']) ?><br><small><?= (int)$r['nights'] ?> night(s) · <?= (int)$r['adults'] + (int)$r['children'] ?> guest(s)</small></td>
            <td><?= e(money($r['total_amount'])) ?><br><small style="color:var(--success);">Paid: <?= e(money($r['amount_paid'])) ?></small> · <small style="color:var(--danger);">Bal: <?= e(money($r['balance_due'])) ?></small></td>
            <td><span class="badge <?= status_badge_class($r['status']) ?>"><?= e(human_status($r['status'])) ?></span></td>
            <td><span class="badge <?= status_badge_class($r['payment_status']) ?>"><?= e(human_status($r['payment_status'])) ?></span></td>
            <td><a class="btn btn-sm btn-primary" href="/admin?module=reservations&view_id=<?= (int)$r['id'] ?>">Open</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Create Manual / Phone / WhatsApp Reservation -->
<div class="card">
  <div class="card-head"><h3>Create Reservation (Phone / WhatsApp / Corporate / Walk-In)</h3></div>
  <form method="post" action="/admin?module=reservations">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create_reservation">
    <div class="form-row">
      <div class="field"><label>Guest Full Name</label><input type="text" name="full_name" required></div>
      <div class="field"><label>Telephone / WhatsApp</label><input type="tel" name="phone" required></div>
      <div class="field"><label>Email</label><input type="email" name="email"></div>
      <div class="field"><label>Booking Source</label>
        <select name="source"><option value="whatsapp">WhatsApp</option><option value="phone">Phone Call</option><option value="walk_in">Walk-In</option><option value="corporate">Corporate</option></select>
      </div>
    </div>
    <div class="form-row">
      <div class="field"><label>Suite Category</label>
        <select name="room_category_id" required>
          <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?> (<?= e(money($c['base_rate'])) ?>/n)</option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Check-in</label><input type="date" name="check_in_date" value="<?= date('Y-m-d') ?>" required></div>
      <div class="field"><label>Check-out</label><input type="date" name="check_out_date" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></div>
      <div class="field"><label>Adults</label><input type="number" name="adults" min="1" max="4" value="1"></div>
    </div>
    <div class="field"><label>Special Requests</label><input type="text" name="special_requests"></div>
    <button class="btn btn-primary" type="submit">Save Reservation</button>
  </form>
</div>
