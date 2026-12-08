<?php
declare(strict_types=1);

class Auth
{
    private static ?array $currentAdmin = null;
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function user(): ?array
    {
        if (self::$currentAdmin !== null) {
            return self::$currentAdmin;
        }
        $adminId = $_SESSION['admin_id'] ?? null;
        if (!$adminId) {
            return null;
        }

        // Enforce session timeout
        $timeoutMin = max(5, (int)Settings::get('session_timeout_minutes', '60'));
        $lastActive = (int)($_SESSION['admin_last_activity'] ?? time());
        if ((time() - $lastActive) > ($timeoutMin * 60)) {
            self::logout();
            flash('warning', 'Your session expired due to inactivity. Please sign in again.');
            return null;
        }
        $_SESSION['admin_last_activity'] = time();

        $admin = Database::fetch(
            'SELECT a.*, r.slug AS role_slug, r.name AS role_name, r.permissions_json
             FROM admins a
             JOIN roles r ON r.id = a.role_id
             WHERE a.id = ? AND a.is_active = 1',
            [(int)$adminId]
        );
        if (!$admin) {
            self::logout();
            return null;
        }
        $admin['permissions'] = json_decode((string)$admin['permissions_json'], true) ?: [];
        self::$currentAdmin = $admin;
        return $admin;
    }

    public static function id(): int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : 0;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function can(string $permission): bool
    {
        $u = self::user();
        if (!$u) {
            return false;
        }
        $perms = $u['permissions'] ?? [];
        if (in_array('*', $perms, true)) {
            return true;
        }
        if (in_array($permission, $perms, true)) {
            return true;
        }
        // Check wildcard prefix e.g. rooms.view satisfied by rooms.manage
        if (str_ends_with($permission, '.view')) {
            $prefix = substr($permission, 0, -5);
            if (in_array($prefix . '.manage', $perms, true)) {
                return true;
            }
        }
        return false;
    }

    public static function requireAuth(): array
    {
        $u = self::user();
        if (!$u) {
            redirect('/admin?module=login');
        }
        return $u;
    }

    public static function requirePermission(string $permission): void
    {
        self::requireAuth();
        if (!self::can($permission)) {
            Logger::activity('permission_denied', 'module', $permission, 'Attempted access without permission');
            http_response_code(403);
            flash('error', 'Access denied: your administrator role does not have permission for this action.');
            redirect('/admin?module=dashboard');
        }
    }

    /**
     * Step 1 of login: verify username/email & password with brute-force lockout protection.
     * Returns ['status' => 'ok'|'2fa_required'|'error', 'message' => string]
     */
    public static function attempt(string $identifier, string $password): array
    {
        $identifier = trim($identifier);
        $admin = Database::fetch(
            'SELECT a.*, r.slug AS role_slug FROM admins a JOIN roles r ON r.id = a.role_id
             WHERE (a.username = ? OR a.email = ?) LIMIT 1',
            [$identifier, $identifier]
        );

        if (!$admin) {
            Logger::activity('login_failed', 'admin', $identifier, 'Unknown account login attempt', null);
            return ['status' => 'error', 'message' => 'Invalid credentials.'];
        }

        if ((int)$admin['is_active'] !== 1) {
            Logger::activity('login_blocked_inactive', 'admin', $admin['id'], 'Inactive account attempted login', (int)$admin['id']);
            return ['status' => 'error', 'message' => 'This administrator account has been deactivated.'];
        }

        if (!empty($admin['locked_until']) && strtotime($admin['locked_until']) > time()) {
            $mins = (int)ceil((strtotime($admin['locked_until']) - time()) / 60);
            return ['status' => 'error', 'message' => "Account temporarily locked after repeated failed attempts. Try again in {$mins} minute(s)."];
        }

        if (!password_verify($password, $admin['password_hash'])) {
            $attempts = (int)$admin['failed_attempts'] + 1;
            $lockedUntil = $attempts >= 5 ? date('Y-m-d H:i:s', time() + 900) : null;
            Database::update('admins', [
                'failed_attempts' => $attempts,
                'locked_until'    => $lockedUntil,
            ], 'id = ?', [$admin['id']]);
            Logger::activity('login_failed', 'admin', $admin['id'], "Invalid password (attempt {$attempts})", (int)$admin['id']);
            return ['status' => 'error', 'message' => $lockedUntil ? 'Too many failed attempts. Account locked for 15 minutes.' : 'Invalid credentials.'];
        }

        // Password verified — check if TOTP 2FA is enabled
        if ((int)$admin['totp_enabled'] === 1 && !empty($admin['totp_secret'])) {
            $_SESSION['pending_2fa_admin_id'] = (int)$admin['id'];
            $_SESSION['pending_2fa_expires']  = time() + 300;
            return ['status' => '2fa_required', 'message' => 'Enter your 6-digit authenticator code.'];
        }

        self::completeLogin((int)$admin['id']);
        return ['status' => 'ok', 'message' => 'Signed in successfully.'];
    }

    public static function verifyPending2FA(string $code): array
    {
        $adminId = (int)($_SESSION['pending_2fa_admin_id'] ?? 0);
        $expires = (int)($_SESSION['pending_2fa_expires'] ?? 0);
        if (!$adminId || time() > $expires) {
            unset($_SESSION['pending_2fa_admin_id'], $_SESSION['pending_2fa_expires']);
            return ['status' => 'error', 'message' => '2FA session expired. Please sign in again.'];
        }
        $admin = Database::fetch('SELECT id, totp_secret FROM admins WHERE id = ? AND is_active = 1', [$adminId]);
        if (!$admin || !self::verifyTotp((string)$admin['totp_secret'], $code)) {
            Logger::activity('2fa_failed', 'admin', $adminId, 'Invalid 2FA code supplied', $adminId);
            return ['status' => 'error', 'message' => 'Invalid 6-digit authentication code.'];
        }
        unset($_SESSION['pending_2fa_admin_id'], $_SESSION['pending_2fa_expires']);
        self::completeLogin($adminId);
        return ['status' => 'ok', 'message' => 'Two-factor authentication verified.'];
    }

    private static function completeLogin(int $adminId): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['admin_id']            = $adminId;
        $_SESSION['admin_last_activity'] = time();
        self::$currentAdmin              = null;

        Database::update('admins', [
            'failed_attempts' => 0,
            'locked_until'    => null,
            'last_login_at'   => date('Y-m-d H:i:s'),
            'last_login_ip'   => client_ip(),
        ], 'id = ?', [$adminId]);

        Logger::activity('admin_login', 'admin', $adminId, 'Administrator signed in', $adminId);
    }

    public static function logout(): void
    {
        if (!empty($_SESSION['admin_id'])) {
            Logger::activity('admin_logout', 'admin', $_SESSION['admin_id'], 'Administrator signed out', (int)$_SESSION['admin_id']);
        }
        self::$currentAdmin = null;
        unset($_SESSION['admin_id'], $_SESSION['admin_last_activity'], $_SESSION['pending_2fa_admin_id'], $_SESSION['pending_2fa_expires']);
    }

    // --- Password Reset ---
    public static function createPasswordReset(string $email): ?string
    {
        $admin = Database::fetch('SELECT id, full_name, email FROM admins WHERE email = ? AND is_active = 1', [trim($email)]);
        if (!$admin) {
            return null;
        }
        $rawToken = bin2hex(random_bytes(24));
        Database::insert('admin_password_resets', [
            'admin_id'   => $admin['id'],
            'token_hash' => hash('sha256', $rawToken),
            'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        ]);
        Logger::activity('password_reset_requested', 'admin', $admin['id'], 'Password reset token issued', (int)$admin['id']);
        return $rawToken;
    }

    public static function consumePasswordReset(string $rawToken, string $newPassword): array
    {
        if (strlen($newPassword) < 10) {
            return ['ok' => false, 'message' => 'Password must be at least 10 characters long.'];
        }
        $row = Database::fetch(
            'SELECT * FROM admin_password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ? LIMIT 1',
            [hash('sha256', trim($rawToken)), date('Y-m-d H:i:s')]
        );
        if (!$row) {
            return ['ok' => false, 'message' => 'Reset token is invalid or has expired.'];
        }
        Database::update('admins', [
            'password_hash'   => password_hash($newPassword, PASSWORD_DEFAULT),
            'failed_attempts' => 0,
            'locked_until'    => null,
        ], 'id = ?', [$row['admin_id']]);
        Database::update('admin_password_resets', ['used_at' => date('Y-m-d H:i:s')], 'id = ?', [$row['id']]);
        Logger::activity('password_reset_completed', 'admin', $row['admin_id'], 'Password updated via reset token', (int)$row['admin_id']);
        return ['ok' => true, 'message' => 'Password updated successfully. You may now sign in.'];
    }

    // --- RFC 6238 TOTP Two-Factor Authentication ---
    public static function generateTotpSecret(int $length = 16): string
    {
        $secret = '';
        $bytes = random_bytes($length);
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[ord($bytes[$i]) & 31];
        }
        return $secret;
    }

    public static function totpUri(string $secret, string $accountLabel): string
    {
        $issuer = rawurlencode(Settings::get('hotel_name', 'Brentford Retro Apartments'));
        $label  = rawurlencode($accountLabel);
        return "otpauth://totp/{$issuer}:{$label}?secret={$secret}&issuer={$issuer}&digits=6&period=30";
    }

    public static function verifyTotp(string $secret, string $code, int $window = 1): bool
    {
        $code = preg_replace('/[^0-9]/', '', $code) ?? '';
        if (strlen($code) !== 6 || $secret === '') {
            return false;
        }
        $timeSlice = (int)floor(time() / 30);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::calculateTotp($secret, $timeSlice + $i), $code)) {
                return true;
            }
        }
        return false;
    }

    public static function calculateTotp(string $secret, int $timeSlice): string
    {
        $key = self::base32Decode($secret);
        $time = pack('N*', 0) . pack('N*', $timeSlice);
        $hmac = hash_hmac('sha1', $time, $key, true);
        $offset = ord(substr($hmac, -1)) & 0x0F;
        $hashPart = substr($hmac, $offset, 4);
        $value = unpack('N', $hashPart)[1] & 0x7FFFFFFF;
        return str_pad((string)($value % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private static function base32Decode(string $secret): string
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';
        for ($i = 0; $i < strlen($secret); $i++) {
            $val = strpos(self::BASE32_ALPHABET, $secret[$i]);
            if ($val === false) continue;
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }
        return $output;
    }
}
