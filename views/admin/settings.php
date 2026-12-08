<form method="post" action="/admin?module=settings">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save_settings">

  <div class="grid-2">
    <div class="card">
      <div class="card-head"><h2>Hotel Identity, Contact &amp; Operational Times</h2></div>
      <div class="field"><label>Official Business Name</label><input type="text" name="s[hotel_name]" value="<?= e(Settings::get('hotel_name')) ?>" required></div>
      <div class="form-row">
        <div class="field"><label>Short Brand Title</label><input type="text" name="s[hotel_short_name]" value="<?= e(Settings::get('hotel_short_name')) ?>"></div>
        <div class="field"><label>Nav Subline</label><input type="text" name="s[hotel_subline]" value="<?= e(Settings::get('hotel_subline')) ?>"></div>
      </div>
      <div class="field"><label>Official Standardised Address</label><input type="text" name="s[official_address]" value="<?= e(Settings::get('official_address')) ?>" required></div>
      <div class="form-row">
        <div class="field"><label>WhatsApp (E.164)</label><input type="text" name="s[whatsapp_number]" value="<?= e(Settings::get('whatsapp_number')) ?>" required></div>
        <div class="field"><label>WhatsApp Display</label><input type="text" name="s[whatsapp_display]" value="<?= e(Settings::get('whatsapp_display')) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Telephone (E.164)</label><input type="text" name="s[phone_number]" value="<?= e(Settings::get('phone_number')) ?>" required></div>
        <div class="field"><label>Telephone Display</label><input type="text" name="s[phone_display]" value="<?= e(Settings::get('phone_display')) ?>" required></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Reservations Email</label><input type="email" name="s[email_reservations]" value="<?= e(Settings::get('email_reservations')) ?>" placeholder="Configure official email"></div>
        <div class="field"><label>Check-in / Check-out Times</label>
          <div style="display:flex;gap:.4rem;">
            <input type="text" name="s[checkin_time]" value="<?= e(Settings::get('checkin_time', '1:00 PM')) ?>" title="Check-in time">
            <input type="text" name="s[checkout_time]" value="<?= e(Settings::get('checkout_time', '12:00 PM')) ?>" title="Check-out time">
          </div>
        </div>
      </div>
      <div class="form-row">
        <div class="field"><label>Temporary Hold Duration (Minutes)</label><input type="number" name="s[hold_duration_minutes]" value="<?= e(Settings::get('hold_duration_minutes', '30')) ?>" min="15"></div>
        <div class="field"><label>Tax Rate (%)</label><input type="number" step="0.1" name="s[tax_rate_percent]" value="<?= e(Settings::get('tax_rate_percent', '0')) ?>" min="0"></div>
      </div>
      <div class="field"><label>Footer Brand Summary</label><textarea name="s[footer_about]" rows="2"><?= e(Settings::get('footer_about')) ?></textarea></div>
    </div>

    <div class="card">
      <div class="card-head"><h2>Bank Transfer &amp; Online Payment Gateways</h2></div>
      <div class="field"><label>Official Bank Name</label><input type="text" name="s[bank_name]" value="<?= e(Settings::get('bank_name')) ?>" placeholder="e.g. Zenith Bank / GTBank"></div>
      <div class="form-row">
        <div class="field"><label>Bank Account Name</label><input type="text" name="s[bank_account_name]" value="<?= e(Settings::get('bank_account_name')) ?>"></div>
        <div class="field"><label>Bank Account Number</label><input type="text" name="s[bank_account_number]" value="<?= e(Settings::get('bank_account_number')) ?>"></div>
      </div>
      <hr style="border:none;border-top:1px solid var(--line);margin:1rem 0;">
      <div class="form-row">
        <div class="field"><label>Paystack Integration</label>
          <select name="s[paystack_enabled]"><option value="0" <?= Settings::get('paystack_enabled') !== '1' ? 'selected' : '' ?>>Disabled</option><option value="1" <?= Settings::get('paystack_enabled') === '1' ? 'selected' : '' ?>>Enabled</option></select>
        </div>
        <div class="field"><label>Paystack Public Key</label><input type="text" name="s[paystack_public_key]" value="<?= e(Settings::get('paystack_public_key')) ?>" placeholder="pk_live_..."></div>
      </div>
      <div class="field"><label>Paystack Secret Key (leave blank to keep current)</label><input type="password" name="secret[paystack_secret_key]" placeholder="sk_live_..."></div>
      <div class="form-row">
        <div class="field"><label>Flutterwave Integration</label>
          <select name="s[flutterwave_enabled]"><option value="0" <?= Settings::get('flutterwave_enabled') !== '1' ? 'selected' : '' ?>>Disabled</option><option value="1" <?= Settings::get('flutterwave_enabled') === '1' ? 'selected' : '' ?>>Enabled</option></select>
        </div>
        <div class="field"><label>Flutterwave Public Key</label><input type="text" name="s[flutterwave_public_key]" value="<?= e(Settings::get('flutterwave_public_key')) ?>" placeholder="FLWPUBK-..."></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Flutterwave Secret Key</label><input type="password" name="secret[flutterwave_secret_key]" placeholder="FLWSECK-..."></div>
        <div class="field"><label>Flutterwave Webhook Hash</label><input type="password" name="secret[flutterwave_webhook_hash]" placeholder="Webhook verif-hash"></div>
      </div>
      <small style="color:var(--muted);">Paystack Webhook: <code><?= e(app_url('api/webhook/paystack')) ?></code><br>Flutterwave Webhook: <code><?= e(app_url('api/webhook/flutterwave')) ?></code></small>
    </div>
  </div>

  <div class="grid-2">
    <div class="card">
      <div class="card-head"><h3>WhatsApp Business Cloud API &amp; SMS</h3></div>
      <div class="form-row">
        <div class="field"><label>WhatsApp Cloud API</label>
          <select name="s[whatsapp_api_enabled]"><option value="0" <?= Settings::get('whatsapp_api_enabled') !== '1' ? 'selected' : '' ?>>Disabled (Click-to-Chat Fallback)</option><option value="1" <?= Settings::get('whatsapp_api_enabled') === '1' ? 'selected' : '' ?>>Enabled</option></select>
        </div>
        <div class="field"><label>Meta Phone Number ID</label><input type="text" name="s[whatsapp_phone_number_id]" value="<?= e(Settings::get('whatsapp_phone_number_id')) ?>"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Permanent Access Token</label><input type="password" name="secret[whatsapp_access_token]" placeholder="Leave blank to keep existing"></div>
        <div class="field"><label>Webhook Verify Token</label><input type="text" name="s[whatsapp_webhook_verify_token]" value="<?= e(Settings::get('whatsapp_webhook_verify_token')) ?>"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>SMS Gateway (Termii)</label>
          <select name="s[sms_enabled]"><option value="0" <?= Settings::get('sms_enabled') !== '1' ? 'selected' : '' ?>>Disabled</option><option value="1" <?= Settings::get('sms_enabled') === '1' ? 'selected' : '' ?>>Enabled</option></select>
        </div>
        <div class="field"><label>SMS API Key</label><input type="password" name="secret[sms_api_key]" placeholder="Termii API Key"></div>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>SMTP Email, Social Media &amp; NDPA Security</h3></div>
      <div class="form-row">
        <div class="field"><label>SMTP Email</label>
          <select name="s[smtp_enabled]"><option value="0" <?= Settings::get('smtp_enabled') !== '1' ? 'selected' : '' ?>>Disabled</option><option value="1" <?= Settings::get('smtp_enabled') === '1' ? 'selected' : '' ?>>Enabled</option></select>
        </div>
        <div class="field"><label>SMTP Host</label><input type="text" name="s[smtp_host]" value="<?= e(Settings::get('smtp_host')) ?>" placeholder="mail.yourdomain.com"></div>
        <div class="field"><label>Port</label><input type="number" name="s[smtp_port]" value="<?= e(Settings::get('smtp_port', '587')) ?>"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>SMTP Username</label><input type="text" name="s[smtp_username]" value="<?= e(Settings::get('smtp_username')) ?>"></div>
        <div class="field"><label>SMTP Password</label><input type="password" name="secret[smtp_password]" placeholder="Leave blank to keep existing"></div>
        <div class="field"><label>From Email</label><input type="email" name="s[smtp_from_email]" value="<?= e(Settings::get('smtp_from_email')) ?>"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Instagram URL</label><input type="url" name="s[social_instagram]" value="<?= e(Settings::get('social_instagram')) ?>"></div>
        <div class="field"><label>Facebook URL</label><input type="url" name="s[social_facebook]" value="<?= e(Settings::get('social_facebook')) ?>"></div>
      </div>
      <div class="form-row">
        <div class="field"><label>Session Timeout (Minutes)</label><input type="number" name="s[session_timeout_minutes]" value="<?= e(Settings::get('session_timeout_minutes', '60')) ?>" min="10"></div>
        <div class="field"><label>NDPA Data Retention (Months)</label><input type="number" name="s[ndpa_retention_months]" value="<?= e(Settings::get('ndpa_retention_months', '36')) ?>" min="6"></div>
      </div>
    </div>
  </div>

  <button class="btn btn-primary" type="submit" style="padding:.8rem 2rem;">Save All System Settings</button>
</form>
