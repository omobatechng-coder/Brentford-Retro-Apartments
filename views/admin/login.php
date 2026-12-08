<?php
$hotelName = Settings::get('hotel_name', 'Brentford Retro Apartments');
$logoId = (int)Settings::get('logo_media_id', '10');
$step = $loginStep ?? 'credentials';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Administration Sign In - <?= e($hotelName) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <link rel="stylesheet" href="<?= e(asset_url('/assets/css/admin.css')) ?>">
  <style>
    body{display:flex;align-items:center;justify-content:center;min-height:100vh;padding:1.5rem;background:linear-gradient(135deg,#1F1713 0%,#3B1B1D 100%);}
    .login-card{background:#fff;border:1px solid #E6DDD0;border-radius:14px;padding:2.3rem;width:100%;max-width:430px;box-shadow:0 24px 60px rgba(0,0,0,.35);}
    .login-head{text-align:center;margin-bottom:1.6rem;}
    .login-head img{width:112px;height:84px;border-radius:10px;margin:0 auto .85rem;border:1.5px solid #C29B38;background:#26282E;padding:4px;object-fit:contain;}
  </style>
</head>
<body>
<div class="login-card">
  <div class="login-head">
    <img src="<?= e(MediaManager::url($logoId, false)) ?>" alt="<?= e($hotelName) ?>" width="112" height="84">
    <h1 style="font-size:1.5rem;margin-bottom:.25rem;"><?= e($hotelName) ?></h1>
    <p style="font-size:.84rem;color:#6C5F54;">Hotel Management &amp; Administration Portal</p>
  </div>

  <?php foreach ($flashes as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
  <?php endforeach; ?>

  <?php if ($step === '2fa'): ?>
    <form method="post" action="/admin?module=login">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="verify_2fa">
      <div class="field">
        <label for="totpCode">6-Digit Authenticator Code</label>
        <input id="totpCode" name="totp_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" autofocus required>
      </div>
      <button class="btn btn-primary" type="submit" style="width:100%;padding:.75rem;">Verify &amp; Enter Dashboard</button>
      <p style="text-align:center;margin-top:1rem;font-size:.82rem;"><a href="/admin?module=login">Back to Sign In</a></p>
    </form>

  <?php elseif ($step === 'forgot'): ?>
    <form method="post" action="/admin?module=login">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="request_reset">
      <div class="field">
        <label for="rstEmail">Administrator Email</label>
        <input id="rstEmail" name="email" type="email" required placeholder="admin@example.com">
      </div>
      <button class="btn btn-primary" type="submit" style="width:100%;padding:.75rem;">Generate Password Reset Token</button>
      <p style="text-align:center;margin-top:1rem;font-size:.82rem;"><a href="/admin?module=login">Back to Sign In</a></p>
    </form>

  <?php elseif ($step === 'reset'): ?>
    <form method="post" action="/admin?module=login">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="complete_reset">
      <div class="field">
        <label for="rstToken">Reset Token</label>
        <input id="rstToken" name="token" type="text" value="<?= e($_GET['token'] ?? '') ?>" required>
      </div>
      <div class="field">
        <label for="rstPass">New Password (min 10 chars)</label>
        <input id="rstPass" name="new_password" type="password" minlength="10" required>
      </div>
      <button class="btn btn-primary" type="submit" style="width:100%;padding:.75rem;">Update Password</button>
      <p style="text-align:center;margin-top:1rem;font-size:.82rem;"><a href="/admin?module=login">Back to Sign In</a></p>
    </form>

  <?php else: ?>
    <form method="post" action="/admin?module=login">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="login">
      <div class="field">
        <label for="admUser">Username or Email</label>
        <input id="admUser" name="identifier" type="text" autocomplete="username" autofocus required>
      </div>
      <div class="field">
        <label for="admPass">Password</label>
        <input id="admPass" name="password" type="password" autocomplete="current-password" required>
      </div>
      <button class="btn btn-primary" type="submit" style="width:100%;padding:.75rem;">Sign In to Portal</button>
      <div style="display:flex;justify-content:space-between;margin-top:1rem;font-size:.8rem;">
        <a href="/admin?module=login&step=forgot">Forgot Password?</a>
        <a href="/">Return to Public Site</a>
      </div>
    </form>
  <?php endif; ?>
</div>
</body>
</html>
