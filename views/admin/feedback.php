<div class="grid-3" style="margin-bottom:1.2rem;">
  <div class="kpi-card"><div class="kpi-label">Total Feedback Received</div><div class="kpi-value"><?= count($items) ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Average Rating</div><div class="kpi-value"><?= $avgRating > 0 ? number_format($avgRating, 1) . ' / 5' : '—' ?></div></div>
  <div class="kpi-card"><div class="kpi-label">Published Verified Testimonials</div><div class="kpi-value" style="color:var(--success);"><?= (int)$publishedTestimonials ?></div></div>
</div>

<div class="card">
  <div class="card-head">
    <h2>Guest Reviews, Verified Testimonials &amp; Complaints Resolution</h2>
    <span style="font-size:.8rem;color:var(--muted);">Only verified stays can be published publicly as testimonials.</span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Guest &amp; Type</th><th>Rating &amp; Feedback</th><th>Verified Stay</th><th>Status &amp; Management Response</th></tr></thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:1.6rem;">No guest feedback submitted yet.</td></tr>
        <?php else: foreach ($items as $fb): ?>
          <tr>
            <td>
              <strong><?= e($fb['guest_name']) ?></strong><br>
              <span class="badge <?= $fb['feedback_type'] === 'complaint' ? 'badge-danger' : 'badge-info' ?>"><?= e(ucfirst($fb['feedback_type'])) ?></span><br>
              <small style="color:var(--muted);"><?= e($fb['created_at']) ?></small>
            </td>
            <td style="max-width:340px;">
              <div style="color:var(--gold);"><?= str_repeat('★', (int)$fb['rating']) ?></div>
              <strong><?= e($fb['subject'] ?: '') ?></strong>
              <p style="font-size:.84rem;margin-top:.2rem;"><?= nl2br(e($fb['message'])) ?></p>
            </td>
            <td><?= (int)$fb['is_verified_stay'] ? '<span class="badge badge-success">Verified Stay</span>' : '<span class="badge badge-neutral">Unverified</span>' ?></td>
            <td>
              <form method="post" action="/admin?module=feedback" style="display:flex;flex-direction:column;gap:.35rem;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="moderate_feedback">
                <input type="hidden" name="id" value="<?= (int)$fb['id'] ?>">
                <div style="display:flex;gap:.35rem;">
                  <select name="status" style="padding:.28rem .45rem;border:1px solid var(--line);border-radius:5px;font-size:.78rem;">
                    <?php foreach (['new','in_review','resolved','published','rejected'] as $st): ?>
                      <option value="<?= e($st) ?>" <?= $fb['status'] === $st ? 'selected' : '' ?>><?= e(human_status($st)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input type="text" name="assigned_to" value="<?= e($fb['assigned_to'] ?? '') ?>" placeholder="Assigned handler" style="padding:.28rem .45rem;border:1px solid var(--line);border-radius:5px;font-size:.78rem;width:130px;">
                </div>
                <textarea name="management_response" rows="2" placeholder="Management response / resolution log..." style="padding:.3rem .45rem;border:1px solid var(--line);border-radius:5px;font-size:.78rem;"><?= e($fb['management_response'] ?? '') ?></textarea>
                <div style="display:flex;gap:.65rem;align-items:center;font-size:.78rem;">
                  <label><input type="checkbox" name="is_verified_stay" value="1" <?= (int)$fb['is_verified_stay'] ? 'checked' : '' ?>> Verified Stay</label>
                  <label><input type="checkbox" name="show_as_testimonial" value="1" <?= (int)$fb['show_as_testimonial'] ? 'checked' : '' ?>> Show on Homepage</label>
                  <button class="btn btn-sm btn-primary" type="submit" style="margin-left:auto;">Save</button>
                </div>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
