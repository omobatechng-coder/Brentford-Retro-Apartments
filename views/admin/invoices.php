<div class="card">
  <div class="card-head">
    <h2>Invoices &amp; Official Payment Receipts (<?= count($invoices) ?>)</h2>
    <form method="post" action="/admin?module=invoices" style="display:flex;gap:.5rem;align-items:center;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="issue_invoice">
      <select name="reservation_id" required style="padding:.4rem .6rem;border:1px solid var(--line);border-radius:6px;">
        <option value="">Select booking to issue invoice...</option>
        <?php foreach ($allBookings as $b): ?>
          <option value="<?= (int)$b['id'] ?>"><?= e($b['booking_ref']) ?> - <?= e($b['guest_name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-primary" type="submit">Generate Invoice</button>
    </form>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Document No</th><th>Type</th><th>Booking &amp; Guest</th><th>Total</th><th>Paid</th><th>Balance</th><th>Issued</th><th>Print / PDF</th></tr></thead>
      <tbody>
        <?php if (empty($invoices)): ?>
          <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:1.6rem;">No invoices or receipts issued yet. Verified payments automatically generate receipts.</td></tr>
        <?php else: foreach ($invoices as $inv): ?>
          <tr>
            <td><strong><?= e($inv['invoice_number']) ?></strong></td>
            <td><span class="badge <?= $inv['document_type'] === 'receipt' ? 'badge-success' : 'badge-info' ?>"><?= e(ucfirst($inv['document_type'])) ?></span></td>
            <td><a href="/admin?module=reservations&view_id=<?= (int)$inv['reservation_id'] ?>"><?= e($inv['booking_ref']) ?></a> - <?= e($inv['guest_name']) ?></td>
            <td><?= e(money($inv['total_amount'], true)) ?></td>
            <td style="color:var(--success);"><?= e(money($inv['amount_paid'], true)) ?></td>
            <td style="color:<?= (float)$inv['balance_due'] > 0 ? 'var(--danger)' : 'var(--muted)' ?>;"><?= e(money($inv['balance_due'], true)) ?></td>
            <td><?= e($inv['issued_at']) ?></td>
            <td><a class="btn btn-sm btn-dark" href="/admin?module=invoices&print_id=<?= (int)$inv['id'] ?>" target="_blank">Print / PDF</a></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
