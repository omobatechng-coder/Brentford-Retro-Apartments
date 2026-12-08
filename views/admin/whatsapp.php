<?php $conn = WhatsAppService::connectionStatus(); ?>
<div class="alert alert-info" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.8rem;">
  <div>
    <strong>WhatsApp Integration Status:</strong> <?= e($conn['status_label']) ?><br>
    <small>Hotel Desk Number: <strong><?= e($conn['hotel_number']) ?></strong> · Webhook URL: <code><?= e(app_url('api/webhook/whatsapp')) ?></code></small>
  </div>
  <a class="btn btn-sm btn-outline" href="/admin?module=settings">Configure Cloud API</a>
</div>

<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Send Booking Message to Guest</h2></div>
    <form method="post" action="/admin?module=whatsapp">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="dispatch_whatsapp">
      <div class="field"><label>Select Reservation</label>
        <select name="reservation_id" required>
          <option value="">Choose booking...</option>
          <?php foreach ($bookings as $b): ?>
            <option value="<?= (int)$b['id'] ?>"><?= e($b['booking_ref']) ?> - <?= e($b['guest_name']) ?> (<?= e($b['guest_phone']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <div class="field"><label>Message Template</label>
          <select name="template_key">
            <?php foreach ($templates as $tpl): ?>
              <option value="<?= e($tpl['template_key']) ?>"><?= e($tpl['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><label>Delivery Channel</label>
          <select name="mode">
            <option value="click">WhatsApp Click-to-Chat (Open in WhatsApp)</option>
            <option value="api">WhatsApp Business Cloud API (Automated)</option>
          </select>
        </div>
      </div>
      <div class="field"><label>Optional Custom Override Message</label><textarea name="custom_body" rows="3" placeholder="Leave blank to populate automatically from booking database & selected template..."></textarea></div>
      <button class="btn btn-whatsapp" type="submit">Prepare / Send WhatsApp Message</button>
    </form>
    <?php if (!empty($_SESSION['last_admin_wa_url'])): ?>
      <div class="alert alert-success" style="margin-top:1rem;">
        <strong>WhatsApp Click-to-Chat Link Prepared (logged honestly as Prepared):</strong><br>
        <a class="btn btn-sm btn-whatsapp" style="margin-top:.5rem;" href="<?= e($_SESSION['last_admin_wa_url']) ?>" target="_blank" rel="noopener">Open in WhatsApp Now &rarr;</a>
      </div>
      <?php unset($_SESSION['last_admin_wa_url']); ?>
    <?php endif; ?>
  </div>

  <div class="card">
    <div class="card-head"><h2>WhatsApp Templates</h2></div>
    <?php foreach ($templates as $tpl): ?>
      <details style="border:1px solid var(--line);border-radius:7px;margin-bottom:.65rem;padding:.7rem .9rem;background:var(--cream);">
        <summary style="cursor:pointer;display:flex;justify-content:space-between;align-items:center;">
          <strong><?= e($tpl['title']) ?></strong>
          <span class="badge <?= (int)$tpl['is_approved'] ? 'badge-success' : 'badge-warning' ?>"><?= (int)$tpl['is_approved'] ? 'Meta Approved' : 'Click-to-Chat / Unapproved' ?></span>
        </summary>
        <form method="post" action="/admin?module=whatsapp" style="margin-top:.8rem;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_template">
          <input type="hidden" name="id" value="<?= (int)$tpl['id'] ?>">
          <div class="form-row">
            <div class="field"><label>Meta Template Name</label><input type="text" name="meta_template_name" value="<?= e($tpl['meta_template_name'] ?? '') ?>"></div>
            <div class="field"><label>Meta Approved?</label>
              <select name="is_approved"><option value="0" <?= !(int)$tpl['is_approved'] ? 'selected' : '' ?>>No</option><option value="1" <?= (int)$tpl['is_approved'] ? 'selected' : '' ?>>Yes</option></select>
            </div>
          </div>
          <div class="field"><label>Template Body (supports {{booking_ref}}, {{guest_name}}, {{room_category}}, {{total_amount}}, {{balance_due}})</label>
            <textarea name="body_template" rows="4"><?= e(str_replace('\n', "\n", $tpl['body_template'])) ?></textarea>
          </div>
          <button class="btn btn-sm btn-primary" type="submit">Update Template</button>
        </form>
      </details>
    <?php endforeach; ?>
  </div>
</div>

<div class="card">
  <div class="card-head"><h3>WhatsApp Communication History (Honest Statuses)</h3></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Direction / Channel</th><th>Recipient</th><th>Subject &amp; Excerpt</th><th>Status</th><th>Provider Response</th></tr></thead>
      <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:1.4rem;">No WhatsApp communications recorded yet.</td></tr>
        <?php else: foreach ($logs as $lg): ?>
          <tr>
            <td style="white-space:nowrap;"><?= e($lg['created_at']) ?></td>
            <td><?= e(ucfirst($lg['direction'])) ?><br><small><?= e($lg['channel']) ?></small></td>
            <td><?= e($lg['recipient']) ?></td>
            <td><strong><?= e($lg['subject'] ?: 'Message') ?></strong><br><small style="color:var(--muted);"><?= e(mb_substr($lg['message_body'], 0, 110)) ?>...</small></td>
            <td><span class="badge <?= status_badge_class($lg['status']) ?>"><?= e(human_status($lg['status'])) ?></span></td>
            <td style="font-size:.76rem;color:var(--muted);max-width:220px;"><?= e(mb_substr((string)($lg['provider_response'] ?: 'Click-to-chat link prepared'), 0, 110)) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
