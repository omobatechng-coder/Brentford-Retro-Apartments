<div class="grid-3" style="margin-bottom:1.25rem;">
  <div class="kpi-card"><div class="kpi-label">Total Verified Receipts</div><div class="kpi-value" style="color:var(--success);"><?= e(money($summary['verified'])) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Awaiting Verification</div><div class="kpi-value" style="color:var(--warning);"><?= e(money($summary['pending'])) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Total Refunds Processed</div><div class="kpi-value" style="color:var(--danger);"><?= e(money($summary['refunded'])) ?></div></div>
</div>

<div class="card">
  <div class="card-head">
    <h2>Payment Ledger &amp; Bank Transfer Verification</h2>
    <span style="font-size:.8rem;color:var(--muted);">Paystack: <strong><?= Settings::get('paystack_enabled') === '1' ? 'Enabled' : 'Not Configured' ?></strong> · Flutterwave: <strong><?= Settings::get('flutterwave_enabled') === '1' ? 'Enabled' : 'Not Configured' ?></strong></span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Payment Ref</th><th>Booking &amp; Guest</th><th>Method / Type</th><th>Amount</th><th>Gateway Ref</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:1.6rem;">No payment records yet.</td></tr>
        <?php else: foreach ($payments as $p): ?>
          <tr>
            <td><strong><?= e($p['payment_ref']) ?></strong><br><small style="color:var(--muted);"><?= e($p['paid_at']) ?></small></td>
            <td><a href="/admin?module=reservations&view_id=<?= (int)$p['reservation_id'] ?>"><?= e($p['booking_ref']) ?></a><br><small><?= e($p['guest_name']) ?></small></td>
            <td><?= e(human_status($p['gateway'])) ?><br><small><?= e(human_status($p['payment_type'])) ?></small></td>
            <td><strong><?= e(money($p['amount'], true)) ?></strong></td>
            <td><?= e($p['gateway_reference'] ?: '-') ?><br><small style="color:var(--muted);"><?= e($p['proof_note'] ?: '') ?></small></td>
            <td><span class="badge <?= status_badge_class($p['status']) ?>"><?= e(human_status($p['status'])) ?></span></td>
            <td>
              <?php if ($p['status'] === 'pending_verification'): ?>
                <form method="post" action="/admin?module=payments" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="verify_payment">
                  <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
                  <button class="btn btn-sm btn-success" type="submit">Verify &amp; Confirm</button>
                </form>
              <?php else: ?>
                <span style="font-size:.76rem;color:var(--muted);">Verified <?= e($p['verified_at'] ? date('d M', strtotime($p['verified_at'])) : '') ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-head"><h3>Record New Payment or Refund</h3></div>
  <form method="post" action="/admin?module=payments">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="record_payment">
    <div class="form-row">
      <div class="field"><label>Reservation</label>
        <select name="reservation_id" required>
          <option value="">Select booking...</option>
          <?php foreach ($openBookings as $ob): ?>
            <option value="<?= (int)$ob['id'] ?>"><?= e($ob['booking_ref']) ?> - <?= e($ob['guest_name']) ?> (Bal: <?= e(money($ob['balance_due'])) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Amount (₦)</label><input type="number" step="0.01" name="amount" required></div>
      <div class="field"><label>Method</label>
        <select name="gateway">
          <option value="bank_transfer">Bank Transfer</option>
          <option value="pos">POS Terminal</option>
          <option value="cash">Cash</option>
          <option value="manual_refund">Manual Refund</option>
        </select>
      </div>
      <div class="field"><label>Payment Type</label>
        <select name="payment_type">
          <option value="deposit">Deposit</option>
          <option value="part_payment">Part Payment</option>
          <option value="full_payment">Full Payment</option>
          <option value="balance">Remaining Balance</option>
          <option value="refund">Refund</option>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="field"><label>Bank / Gateway Reference</label><input type="text" name="gateway_reference" placeholder="Unique transaction reference"></div>
      <div class="field"><label>Verification Note</label><input type="text" name="proof_note" placeholder="Account statement check, POS slip #..."></div>
    </div>
    <label style="display:flex;align-items:center;gap:.45rem;font-size:.82rem;margin-bottom:.85rem;">
      <input type="checkbox" name="verify_now" value="1"> Mark as Verified immediately (leave unchecked for bank transfers awaiting confirmation)
    </label>
    <button class="btn btn-primary" type="submit">Save Payment Record</button>
  </form>
</div>
