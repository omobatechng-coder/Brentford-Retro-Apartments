<div class="card">
  <div class="card-head">
    <h2>Live Room Housekeeping Status Board</h2>
    <span style="font-size:.82rem;color:var(--muted);">Rooms marked Maintenance or Out of Service are automatically blocked from online booking.</span>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Room</th><th>Suite Category</th><th>Current Status</th><th>Bookable</th><th>Last Cleaned</th><th>Update Status</th></tr></thead>
      <tbody>
        <?php foreach ($rooms as $rm): ?>
          <tr>
            <td><strong>Room <?= e($rm['room_number']) ?></strong><br><small style="color:var(--muted);"><?= e($rm['floor_label']) ?></small></td>
            <td><?= e($rm['category_name']) ?></td>
            <td><span class="badge <?= status_badge_class($rm['status']) ?>"><?= e(human_status($rm['status'])) ?></span></td>
            <td><?= (int)$rm['is_bookable'] && !in_array($rm['status'], ['maintenance','out_of_service'], true) ? '<span style="color:var(--success);font-weight:600;">Yes</span>' : '<span style="color:var(--danger);font-weight:600;">Blocked</span>' ?></td>
            <td><?= e($rm['last_cleaned_at'] ?: '—') ?></td>
            <td>
              <form method="post" action="/admin?module=housekeeping" style="display:inline-flex;gap:.35rem;align-items:center;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_room_status">
                <input type="hidden" name="physical_room_id" value="<?= (int)$rm['id'] ?>">
                <select name="status" style="padding:.32rem .45rem;border:1px solid var(--line);border-radius:5px;font-size:.8rem;">
                  <?php foreach (['vacant','occupied','dirty','cleaning','awaiting_inspection','clean_ready','maintenance','out_of_service'] as $st): ?>
                    <option value="<?= e($st) ?>" <?= $rm['status'] === $st ? 'selected' : '' ?>><?= e(human_status($st)) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-sm btn-outline" type="submit">Apply</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-asymmetric">
  <div class="card">
    <div class="card-head"><h3>Housekeeping Tasks &amp; Inspection Records</h3></div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Room</th><th>Task Type</th><th>Assigned Staff</th><th>Priority</th><th>Status</th><th>Update</th></tr></thead>
        <tbody>
          <?php if (empty($tasks)): ?>
            <tr><td colspan="6" style="text-align:center;color:var(--muted);padding:1.4rem;">No housekeeping tasks logged yet. Check-outs automatically generate cleaning tasks here.</td></tr>
          <?php else: foreach ($tasks as $t): ?>
            <tr>
              <td><strong>Room <?= e($t['room_number']) ?></strong></td>
              <td><?= e(human_status($t['task_type'])) ?><br><small style="color:var(--muted);"><?= e($t['notes'] ?: '') ?></small></td>
              <td><?= e($t['assigned_to'] ?: 'Unassigned') ?></td>
              <td><span class="badge <?= status_badge_class($t['priority']) ?>"><?= e(human_status($t['priority'])) ?></span></td>
              <td><span class="badge <?= status_badge_class($t['status']) ?>"><?= e(human_status($t['status'])) ?></span></td>
              <td>
                <form method="post" action="/admin?module=housekeeping" style="display:inline-flex;gap:.3rem;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="update_task_status">
                  <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                  <select name="status" style="padding:.28rem .4rem;font-size:.76rem;border:1px solid var(--line);border-radius:5px;">
                    <?php foreach (['pending','in_progress','awaiting_inspection','completed'] as $ts): ?>
                      <option value="<?= e($ts) ?>" <?= $t['status'] === $ts ? 'selected' : '' ?>><?= e(human_status($ts)) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-success" type="submit">Save</button>
                </form>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-head"><h3>Assign Cleaning Task</h3></div>
    <form method="post" action="/admin?module=housekeeping">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_task">
      <div class="field"><label>Physical Room</label>
        <select name="physical_room_id" required>
          <?php foreach ($rooms as $rm): ?><option value="<?= (int)$rm['id'] ?>">Room <?= e($rm['room_number']) ?> (<?= e(human_status($rm['status'])) ?>)</option><?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label>Task Type</label>
        <select name="task_type">
          <option value="checkout_clean">Check-Out Cleaning</option>
          <option value="stayover_clean">Stayover Refresh</option>
          <option value="deep_clean">Deep Cleaning</option>
          <option value="inspection">Supervisor Inspection</option>
          <option value="turndown">Evening Turndown</option>
        </select>
      </div>
      <div class="field"><label>Assigned Staff Member</label><input type="text" name="assigned_to" placeholder="Housekeeper name" required></div>
      <div class="field"><label>Priority</label>
        <select name="priority"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option><option value="low">Low</option></select>
      </div>
      <div class="field"><label>Notes</label><textarea name="notes" rows="2"></textarea></div>
      <button class="btn btn-primary" type="submit" style="width:100%;">Assign Task</button>
    </form>
  </div>
</div>
