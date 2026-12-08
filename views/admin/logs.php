<div class="card">
  <div class="card-head"><h2>Administrator Activity Audit Trail (Latest 100 Real Actions)</h2></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Timestamp</th><th>Administrator</th><th>Action</th><th>Entity</th><th>Details</th><th>IP Address</th></tr></thead>
      <tbody>
        <?php if (empty($activityLogs)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);">No activity logs yet.</td></tr>
        <?php else: foreach ($activityLogs as $lg): ?>
          <tr>
            <td style="white-space:nowrap;"><?= e($lg['created_at']) ?></td>
            <td><strong><?= e($lg['admin_name'] ?: 'System / Public') ?></strong></td>
            <td><span class="badge badge-info"><?= e($lg['action']) ?></span></td>
            <td><?= e(($lg['entity_type'] ?: '') . ($lg['entity_id'] ? ' #' . $lg['entity_id'] : '')) ?></td>
            <td><?= e($lg['details'] ?: '-') ?></td>
            <td><code><?= e($lg['ip_address'] ?: '') ?></code></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (Auth::can('*')): ?>
<div class="card">
  <div class="card-head"><h3>Application &amp; Integration Error Log</h3></div>
  <?php if (empty($errorLines)): ?>
    <p style="color:var(--success);font-size:.86rem;">✓ No application errors logged.</p>
  <?php else: ?>
    <pre style="background:#1F1713;color:#F6EFE2;padding:1rem;border-radius:8px;font-size:.76rem;max-height:260px;overflow:auto;"><?= e(implode("\n", $errorLines)) ?></pre>
  <?php endif; ?>
</div>
<?php endif; ?>
