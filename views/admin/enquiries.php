<div class="card">
  <div class="card-head"><h2>Website Contact Enquiries (<?= count($enquiries) ?>)</h2></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Sender</th><th>Subject &amp; Message</th><th>Status &amp; Follow-up</th></tr></thead>
      <tbody>
        <?php if (empty($enquiries)): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:1.6rem;">No website enquiries received yet.</td></tr>
        <?php else: foreach ($enquiries as $eq): ?>
          <tr>
            <td style="white-space:nowrap;"><?= e($eq['created_at']) ?></td>
            <td><strong><?= e($eq['full_name']) ?></strong><br><?= e($eq['phone']) ?><br><small><?= e($eq['email'] ?: '') ?></small></td>
            <td style="max-width:380px;"><strong><?= e($eq['subject']) ?></strong><p style="font-size:.84rem;color:var(--muted);margin-top:.2rem;"><?= nl2br(e($eq['message'])) ?></p></td>
            <td>
              <form method="post" action="/admin?module=enquiries" style="display:flex;flex-direction:column;gap:.35rem;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_enquiry">
                <input type="hidden" name="id" value="<?= (int)$eq['id'] ?>">
                <select name="status" style="padding:.28rem;border:1px solid var(--line);border-radius:5px;font-size:.8rem;">
                  <?php foreach (['new','replied','archived'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $eq['status'] === $st ? 'selected' : '' ?>><?= e(ucfirst($st)) ?></option>
                  <?php endforeach; ?>
                </select>
                <input type="text" name="admin_notes" value="<?= e($eq['admin_notes'] ?? '') ?>" placeholder="Follow-up note" style="padding:.28rem .45rem;border:1px solid var(--line);border-radius:5px;font-size:.78rem;">
                <div style="display:flex;gap:.35rem;">
                  <button class="btn btn-sm btn-primary" type="submit">Update</button>
                  <a class="btn btn-sm btn-whatsapp" href="https://wa.me/<?= e(wa_digits($eq['phone'])) ?>" target="_blank" rel="noopener">WhatsApp</a>
                </div>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
