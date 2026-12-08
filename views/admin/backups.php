<?php if (is_staging()): ?>
<div class="card" style="border-color:var(--burgundy);background:#FFFDF9;">
  <div class="card-head">
    <div>
      <h2 style="color:var(--burgundy);">Staging Preview Test Data Reset</h2>
      <small style="color:var(--muted);">Clears test reservations, test payments, test guests, housekeeping/maintenance tickets, enquiries, feedback, and resets rooms/rates cleanly without touching your 3 staging admin accounts.</small>
    </div>
    <form method="post" action="/admin?module=backups" onsubmit="return confirm('Reset all staging test data back to the clean initial Brentford Retro Apartments seed?');">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="reset_staging_data">
      <button class="btn btn-danger btn-sm" type="submit">Reset Staging Test Data</button>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-head">
    <div>
      <h2>Database Backup &amp; Verified Restoration</h2>
      <small style="color:var(--muted);">Stores full SQL dumps inside private <code>storage/backups/</code> (blocked from HTTP access). Download off-site copies regularly.</small>
    </div>
    <form method="post" action="/admin?module=backups" style="display:flex;gap:.5rem;align-items:center;">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_backup">
      <input type="text" name="notes" placeholder="Optional backup label" style="padding:.42rem .7rem;border:1px solid var(--line);border-radius:6px;">
      <button class="btn btn-primary btn-sm" type="submit">Create SQL Backup Now</button>
    </form>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Filename</th><th>Type</th><th>Size</th><th>Created</th><th>Notes</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (empty($backups)): ?>
          <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:1.6rem;">No backups created yet. Click "Create SQL Backup Now" to generate your first snapshot.</td></tr>
        <?php else: foreach ($backups as $b): ?>
          <tr>
            <td><code><?= e($b['filename']) ?></code></td>
            <td><?= e(human_status($b['backup_type'])) ?></td>
            <td><?= number_format((int)$b['file_size'] / 1024, 1) ?> KB</td>
            <td><?= e($b['created_at']) ?></td>
            <td><?= e($b['notes'] ?: '-') ?></td>
            <td><span class="badge <?= status_badge_class($b['status']) ?>"><?= e(human_status($b['status'])) ?></span></td>
            <td style="display:flex;gap:.4rem;">
              <a class="btn btn-sm btn-outline" href="/admin?module=backups&download_id=<?= (int)$b['id'] ?>">Download SQL</a>
              <form method="post" action="/admin?module=backups" onsubmit="return confirm('Restore database from <?= e($b['filename']) ?>? An automatic pre-restore snapshot will be saved first.');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="restore_backup">
                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                <button class="btn btn-sm btn-danger" type="submit">Restore</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
