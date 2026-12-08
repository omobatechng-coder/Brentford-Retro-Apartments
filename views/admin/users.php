<?php $me = Auth::user(); ?>
<div class="grid-2">
  <!-- Personal Security: 2FA & Password -->
  <div class="card">
    <div class="card-head"><h2>My Security &amp; Two-Factor Authentication (2FA)</h2></div>
    <p style="font-size:.86rem;color:var(--muted);margin-bottom:1rem;">Signed in as <strong><?= e($me['full_name']) ?></strong> (<?= e($me['role_name']) ?>). Status:
      <span class="badge <?= (int)$me['totp_enabled'] ? 'badge-success' : 'badge-warning' ?>"><?= (int)$me['totp_enabled'] ? '2FA Enabled' : '2FA Disabled' ?></span>
    </p>

    <?php if (!(int)$me['totp_enabled']): ?>
      <?php if (!empty($_SESSION['setup_totp_secret'])):
        $sec = $_SESSION['setup_totp_secret'];
        $uri = Auth::totpUri($sec, $me['email']);
      ?>
        <div class="alert alert-info">
          <strong>Add to Google Authenticator / Authy:</strong><br>
          Secret Key: <code style="font-size:1rem;font-weight:700;"><?= e($sec) ?></code><br>
          <small style="word-break:break-all;">OTPAuth URI: <?= e($uri) ?></small>
        </div>
        <form method="post" action="/admin?module=users" style="margin-bottom:1rem;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="confirm_enable_2fa">
          <div class="field"><label>Enter 6-Digit Code from Authenticator to Confirm</label><input type="text" name="totp_code" maxlength="6" required></div>
          <button class="btn btn-success btn-sm" type="submit">Activate 2FA</button>
        </form>
      <?php else: ?>
        <form method="post" action="/admin?module=users" style="margin-bottom:1rem;">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="start_enable_2fa">
          <button class="btn btn-dark btn-sm" type="submit">Enable TOTP Two-Factor Authentication</button>
        </form>
      <?php endif; ?>
    <?php else: ?>
      <form method="post" action="/admin?module=users" style="margin-bottom:1rem;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="disable_2fa">
        <button class="btn btn-danger btn-sm" type="submit">Disable 2FA</button>
      </form>
    <?php endif; ?>

    <hr style="border:none;border-top:1px solid var(--line);margin:1rem 0;">
    <form method="post" action="/admin?module=users">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_my_password">
      <div class="form-row">
        <div class="field"><label>Current Password</label><input type="password" name="current_password" required></div>
        <div class="field"><label>New Password (min 10 chars)</label><input type="password" name="new_password" minlength="10" required></div>
      </div>
      <button class="btn btn-primary btn-sm" type="submit">Update My Password</button>
    </form>
  </div>

  <?php if (Auth::can('*')): ?>
  <div class="card">
    <div class="card-head"><h2>Create Additional Staff Account</h2></div>
    <p style="font-size:.82rem;color:var(--muted);margin-bottom:.9rem;">Brentford Retro Apartments initializes with exactly 3 core administrator accounts. General Managers can add staff accounts with scoped roles here.</p>
    <form method="post" action="/admin?module=users">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create_admin">
      <div class="form-row">
        <div class="field"><label>Full Name</label><input type="text" name="full_name" required></div>
        <div class="field"><label>Username</label><input type="text" name="username" required></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Email</label><input type="email" name="email" required></div>
        <div class="field"><label>Role &amp; Permissions</label>
          <select name="role_id">
            <?php foreach ($roles as $rl): ?><option value="<?= (int)$rl['id'] ?>"><?= e($rl['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="field"><label>Initial Password (min 10 chars)</label><input type="password" name="password" minlength="10" required></div>
      <button class="btn btn-primary btn-sm" type="submit">Create Administrator</button>
    </form>
  </div>
  <?php endif; ?>
</div>

<?php if (Auth::can('*')): ?>
<div class="card">
  <div class="card-head"><h2>Administrator Accounts &amp; Role Access Control (<?= count($admins) ?>)</h2></div>
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Name &amp; Username</th><th>Email</th><th>Role</th><th>2FA</th><th>Last Login</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($admins as $ad): ?>
          <tr>
            <td><strong><?= e($ad['full_name']) ?></strong><br><small style="color:var(--muted);">@<?= e($ad['username']) ?></small></td>
            <td><?= e($ad['email']) ?></td>
            <td><?= e($ad['role_name']) ?></td>
            <td><span class="badge <?= (int)$ad['totp_enabled'] ? 'badge-success' : 'badge-neutral' ?>"><?= (int)$ad['totp_enabled'] ? 'Enabled' : 'Off' ?></span></td>
            <td><?= e($ad['last_login_at'] ?: 'Never') ?><br><small style="color:var(--muted);"><?= e($ad['last_login_ip'] ?: '') ?></small></td>
            <td><span class="badge <?= (int)$ad['is_active'] ? 'badge-success' : 'badge-danger' ?>"><?= (int)$ad['is_active'] ? 'Active' : 'Deactivated' ?></span></td>
            <td>
              <?php if ((int)$ad['id'] !== (int)$me['id']): ?>
                <form method="post" action="/admin?module=users" style="display:inline;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle_admin_active">
                  <input type="hidden" name="id" value="<?= (int)$ad['id'] ?>">
                  <button class="btn btn-sm btn-outline" type="submit"><?= (int)$ad['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                </form>
              <?php else: ?>
                <small style="color:var(--muted);">Current Account</small>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
