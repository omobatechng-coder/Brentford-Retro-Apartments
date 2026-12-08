<div class="card">
  <div class="card-head"><h2>Send Direct Email or SMS Notification</h2></div>
  <form method="post" action="/admin?module=communications">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="send_comm">
    <div class="form-row">
      <div class="field"><label>Channel</label>
        <select name="channel"><option value="email">Email (SMTP)</option><option value="sms">SMS Gateway</option></select>
      </div>
      <div class="field"><label>Recipient (Email or Phone)</label><input type="text" name="recipient" required placeholder="guest@example.com or 0812..."></div>
      <div class="field"><label>Subject (Email)</label><input type="text" name="subject" value="Brentford Retro Apartments — Stay Update"></div>
    </div>
    <div class="field"><label>Message</label><textarea name="message_body" rows="3" required></textarea></div>
    <button class="btn btn-primary btn-sm" type="submit">Dispatch Notification</button>
  </form>
</div>

<div class="card">
  <div class="card-head"><h3>All Multi-Channel Communications Log (WhatsApp · Email · SMS)</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Timestamp</th><th>Channel</th><th>Recipient</th><th>Subject</th><th>Status</th><th>Details</th></tr></thead>
      <tbody>
        <?php if (empty($allComms)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:1.4rem;">No communications logged yet.</td></tr>
        <?php else: foreach ($allComms as $c): ?>
          <tr>
            <td><?= e($c['created_at']) ?></td>
            <td><span class="badge badge-info"><?= e($c['channel']) ?></span></td>
            <td><?= e($c['recipient']) ?></td>
            <td><?= e($c['subject'] ?: '—') ?></td>
            <td><span class="badge <?= status_badge_class($c['status']) ?>"><?= e(human_status($c['status'])) ?></span></td>
            <td style="font-size:.78rem;color:var(--muted);"><?= e(mb_substr((string)($c['provider_response'] ?: $c['message_body']), 0, 120)) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
