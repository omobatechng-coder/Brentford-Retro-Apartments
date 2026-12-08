<div class="grid-asymmetric">
  <div class="card">
    <div class="card-head"><h2>Maintenance &amp; Repair Tickets (<?= count($tickets) ?>)</h2></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Room &amp; Fault</th><th>Priority</th><th>Blocks Booking</th><th>Technician</th><th>Status &amp; Action</th></tr></thead>
        <tbody>
          <?php if (empty($tickets)): ?>
            <tr><td colspan="5" style="text-align:center;color:var(--muted);padding:1.5rem;">No maintenance tickets reported.</td></tr>
          <?php else: foreach ($tickets as $t): ?>
            <tr>
              <td>
                <strong>Room <?= e($t['room_number']) ?> - <?= e($t['title']) ?></strong>
                <div style="font-size:.8rem;color:var(--muted);"><?= e($t['description']) ?></div>
                <?php if (!empty($t['photo_media_id'])): ?>
                  <a href="<?= e(MediaManager::url((int)$t['photo_media_id'])) ?>" target="_blank" style="font-size:.76rem;">View Fault Photo &rarr;</a>
                <?php endif; ?>
                <?php if (!empty($t['resolution_notes'])): ?>
                  <div style="font-size:.78rem;color:var(--success);margin-top:.25rem;">Repair Log: <?= e($t['resolution_notes']) ?></div>
                <?php endif; ?>
              </td>
              <td><span class="badge <?= status_badge_class($t['priority']) ?>"><?= e(human_status($t['priority'])) ?></span></td>
              <td><?= (int)$t['blocks_booking'] ? '<span class="badge badge-danger">Out of Service</span>' : '<span class="badge badge-neutral">No</span>' ?></td>
              <td><?= e($t['assigned_to'] ?: 'Unassigned') ?></td>
              <td>
                <form method="post" action="/admin?module=maintenance" style="display:flex;flex-direction:column;gap:.35rem;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_ticket">
                  <input type="hidden" name="ticket_id" value="<?= (int)$t['id'] ?>">
                  <select name="status" style="padding:.28rem .4rem;font-size:.78rem;border:1px solid var(--line);border-radius:5px;">
                    <?php foreach (['reported','assigned','in_progress','awaiting_inspection','resolved'] as $st): ?>
                      <option value="<?= e($st) ?>" <?= $t['status'] === $st ? 'selected' : '' ?>><?= e(human_status($st)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input type="text" name="resolution_notes" value="<?= e($t['resolution_notes'] ?? '') ?>" placeholder="Repair / inspection notes" style="padding:.28rem .4rem;font-size:.76rem;border:1px solid var(--line);border-radius:5px;">
                  <button class="btn btn-sm btn-primary" type="submit">Update Ticket</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3>Report Room Maintenance Fault</h3></div>
    <form method="post" action="/admin?module=maintenance" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_ticket">
      <div class="field"><label>Physical Room</label>
        <select name="physical_room_id" required>
          <?php foreach ($rooms as $rm): ?><option value="<?= (int)$rm['id'] ?>">Room <?= e($rm['room_number']) ?> (<?= e($rm['category_name']) ?>)</option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Fault Title</label><input type="text" name="title" placeholder="e.g. AC unit servicing needed" required></div>
      <div class="field"><label>Description</label><textarea name="description" rows="3" required></textarea></div>
      <div class="form-row">
        <div class="field"><label>Priority</label>
          <select name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option></select>
        </div>
        <div class="field"><label>Assign Technician</label><input type="text" name="assigned_to" placeholder="Optional"></div>
      </div>
      <div class="field"><label>Fault Photograph (Optional)</label><input type="file" name="fault_photo" accept="image/*"></div>
      <label style="display:flex;align-items:center;gap:.45rem;font-size:.82rem;margin-bottom:.85rem;">
        <input type="checkbox" name="blocks_booking" value="1" checked> Mark room under Maintenance (prevents new online bookings until resolved)
      </label>
      <button class="btn btn-primary" type="submit" style="width:100%;">Log Maintenance Fault</button>
    </form>
  </div>
</div>
