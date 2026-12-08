<?php $rep = $report; ?>
<div class="card no-print">
  <form method="get" action="/admin" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end;">
    <input type="hidden" name="module" value="analytics">
    <div class="field" style="margin:0;"><label>From Date</label><input type="date" name="start" value="<?= e($startDate) ?>"></div>
    <div class="field" style="margin:0;"><label>To Date</label><input type="date" name="end" value="<?= e($endDate) ?>"></div>
    <button class="btn btn-dark btn-sm" type="submit">Generate Report</button>
    <a class="btn btn-outline btn-sm" href="/admin?module=analytics&start=<?= e($startDate) ?>&end=<?= e($endDate) ?>&export=csv">Download CSV (Excel)</a>
    <button class="btn btn-primary btn-sm" type="button" onclick="window.print()">Print / Save PDF Report</button>
  </form>
</div>

<div class="kpi-grid">
  <div class="kpi-card"><div class="kpi-label">Verified Revenue</div><div class="kpi-value" style="color:var(--success);"><?= e(money($rep['verified_revenue'])) ?></div><div class="kpi-sub">Deposits: <?= e(money($rep['deposits_total'])) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Occupancy Rate</div><div class="kpi-value"><?= number_format((float)$rep['occupancy_percent'], 1) ?>%</div><div class="kpi-sub"><?= (int)$rep['room_nights_sold'] ?> / <?= (int)$rep['available_room_nights'] ?> room-nights</div></div>
  <div class="kpi-card"><div class="kpi-label">ADR (Avg Daily Rate)</div><div class="kpi-value"><?= e(money($rep['adr'])) ?></div><div class="kpi-sub">Net booked ÷ nights sold</div></div>
  <div class="kpi-card"><div class="kpi-label">RevPAR</div><div class="kpi-value"><?= e(money($rep['revpar'])) ?></div><div class="kpi-sub">Revenue per available room</div></div>
  <div class="kpi-card"><div class="kpi-label">Outstanding Balances</div><div class="kpi-value" style="color:var(--danger);"><?= e(money($rep['outstanding_balance'])) ?></div><div class="kpi-sub">Active stays in window</div></div>
  <div class="kpi-card"><div class="kpi-label">Discounts &amp; Refunds</div><div class="kpi-value"><?= e(money($rep['total_discounts'] + $rep['refunds_total'])) ?></div><div class="kpi-sub">Disc: <?= e(money($rep['total_discounts'])) ?> · Ref: <?= e(money($rep['refunds_total'])) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Website Page Views</div><div class="kpi-value"><?= (int)$rep['visitors']['page_views'] ?></div><div class="kpi-sub"><?= (int)$rep['visitors']['unique_visitors'] ?> unique visitor(s)</div></div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Revenue &amp; Nights by Suite Category</h3></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Suite Category</th><th>Bookings</th><th>Room-Nights</th><th>Booked Value</th><th>Collected</th></tr></thead>
        <tbody>
          <?php foreach ($rep['by_category'] as $row): ?>
            <tr>
              <td><strong><?= e($row['name']) ?></strong></td>
              <td><?= (int)$row['bookings'] ?></td>
              <td><?= (int)$row['nights'] ?></td>
              <td><?= e(money($row['booked_revenue'])) ?></td>
              <td style="color:var(--success);"><?= e(money($row['collected_revenue'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3>Payment Reconciliation by Method &amp; Status</h3></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Method</th><th>Status</th><th>Transactions</th><th>Amount</th></tr></thead>
        <tbody>
          <?php if (empty($rep['by_gateway'])): ?>
            <tr><td colspan="4" style="text-align:center;color:var(--muted);">No payment transactions in selected period.</td></tr>
          <?php else: foreach ($rep['by_gateway'] as $gw): ?>
            <tr>
              <td><?= e(human_status($gw['gateway'])) ?></td>
              <td><span class="badge <?= status_badge_class($gw['status']) ?>"><?= e(human_status($gw['status'])) ?></span></td>
              <td><?= (int)$gw['cnt'] ?></td>
              <td><strong><?= e(money($gw['total'], true)) ?></strong></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h3>Daily Verified Revenue Breakdown</h3></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Date</th><th>Transactions</th><th>Total Verified</th></tr></thead>
        <tbody>
          <?php if (empty($rep['daily_revenue'])): ?>
            <tr><td colspan="3" style="text-align:center;color:var(--muted);">No verified payments recorded in this date window.</td></tr>
          <?php else: foreach ($rep['daily_revenue'] as $dr): ?>
            <tr><td><?= e($dr['pay_date']) ?></td><td><?= (int)$dr['tx_count'] ?></td><td><strong><?= e(money($dr['total'], true)) ?></strong></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3>Website Visitor Traffic (Real DB Analytics)</h3></div>
    <div style="display:flex;gap:1rem;margin-bottom:.85rem;font-size:.82rem;">
      <?php foreach ($rep['devices'] as $dev): ?>
        <span class="badge badge-info"><?= e(ucfirst($dev['device_type'])) ?>: <?= (int)$dev['views'] ?></span>
      <?php endforeach; ?>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Page Path</th><th>Views</th><th>Unique Visitors</th></tr></thead>
        <tbody>
          <?php if (empty($rep['top_pages'])): ?>
            <tr><td colspan="3" style="text-align:center;color:var(--muted);">No public page visits logged in this period.</td></tr>
          <?php else: foreach ($rep['top_pages'] as $tp): ?>
            <tr><td><code><?= e($tp['page_path']) ?></code></td><td><?= (int)$tp['views'] ?></td><td><?= (int)$tp['visitors'] ?></td></tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
