<?php
declare(strict_types=1);

class Mailer
{
    /**
     * Send notification email via configured SMTP or PHP mail() fallback, recording honest status in communications_log.
     */
    public static function send(
        string $to,
        string $subject,
        string $bodyText,
        ?int $reservationId = null,
        ?int $guestId = null
    ): array {
        $to = trim($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Invalid recipient email address.'];
        }

        $logId = Database::insert('communications_log', [
            'reservation_id' => $reservationId,
            'guest_id'       => $guestId,
            'channel'        => 'email',
            'direction'      => 'outbound',
            'recipient'      => $to,
            'subject'        => $subject,
            'message_body'   => $bodyText,
            'status'         => 'queued',
            'created_by'     => Auth::id() ?: null,
        ]);

        if (is_staging()) {
            Database::update('communications_log', [
                'status'            => 'prepared',
                'provider_response' => 'Staging mode: outbound SMTP email suppressed so real guests are never contacted during testing.',
            ], 'id = ?', [$logId]);
            return ['ok' => false, 'log_id' => $logId, 'error' => 'Staging mode: live SMTP delivery is suppressed.'];
        }

        $smtpEnabled = Settings::get('smtp_enabled', '0') === '1';
        $smtpHost    = Settings::get('smtp_host', '');
        $fromEmail   = Settings::get('smtp_from_email', '') ?: ('no-reply@' . ($_SERVER['HTTP_HOST'] ?? 'brentfordretro.local'));
        $fromName    = Settings::get('smtp_from_name', Settings::get('hotel_name', 'Brentford Retro Apartments'));

        if (!$smtpEnabled || $smtpHost === '') {
            Database::update('communications_log', [
                'status'            => 'failed',
                'provider_response' => 'SMTP is not configured in Admin Settings. Configure SMTP host & credentials to dispatch live emails.',
            ], 'id = ?', [$logId]);
            return ['ok' => false, 'log_id' => $logId, 'error' => 'SMTP not configured in Admin Settings.'];
        }

        $result = self::smtpDeliver(
            $smtpHost,
            (int)Settings::get('smtp_port', '587'),
            Settings::get('smtp_username', ''),
            Settings::get('smtp_password', ''),
            Settings::get('smtp_encryption', 'tls'),
            $fromEmail,
            $fromName,
            $to,
            $subject,
            $bodyText
        );

        Database::update('communications_log', [
            'status'            => $result['ok'] ? 'sent' : 'failed',
            'provider_response' => substr((string)($result['response'] ?? $result['error'] ?? ''), 0, 1000),
        ], 'id = ?', [$logId]);

        return $result + ['log_id' => $logId];
    }

    /**
     * Minimal zero-dependency RFC 5321 SMTP client (works on all cPanel PHP hosts).
     */
    private static function smtpDeliver(
        string $host,
        int $port,
        string $user,
        string $pass,
        string $enc,
        string $fromEmail,
        string $fromName,
        string $to,
        string $subject,
        string $body
    ): array {
        $target = ($enc === 'ssl' ? 'ssl://' : '') . $host;
        $fp = @fsockopen($target, $port, $errno, $errstr, 12);
        if (!$fp) {
            return ['ok' => false, 'error' => "SMTP connect failed: {$errstr} ({$errno})"];
        }
        stream_set_timeout($fp, 12);
        $read = fn() => fgets($fp, 515) ?: '';
        $cmd = function (string $c) use ($fp, $read): string {
            fwrite($fp, $c . "\r\n");
            $resp = '';
            while ($line = $read()) {
                $resp .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }
            return $resp;
        };

        $read(); // greeting
        $cmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        if ($enc === 'tls') {
            $cmd('STARTTLS');
            @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $cmd('EHLO ' . ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        }
        if ($user !== '') {
            $cmd('AUTH LOGIN');
            $cmd(base64_encode($user));
            $authResp = $cmd(base64_encode($pass));
            if (!str_starts_with($authResp, '235')) {
                fclose($fp);
                return ['ok' => false, 'error' => 'SMTP authentication failed: ' . trim($authResp)];
            }
        }
        $cmd("MAIL FROM:<{$fromEmail}>");
        $cmd("RCPT TO:<{$to}>");
        $cmd('DATA');
        $headers = "From: {$fromName} <{$fromEmail}>\r\n"
                 . "To: <{$to}>\r\n"
                 . "Subject: {$subject}\r\n"
                 . "MIME-Version: 1.0\r\n"
                 . "Content-Type: text/plain; charset=UTF-8\r\n"
                 . "Date: " . date('r') . "\r\n\r\n";
        $dataResp = $cmd($headers . str_replace("\n.", "\n..", $body) . "\r\n.");
        $cmd('QUIT');
        fclose($fp);

        if (str_starts_with($dataResp, '250')) {
            return ['ok' => true, 'response' => trim($dataResp)];
        }
        return ['ok' => false, 'error' => 'SMTP rejected message: ' . trim($dataResp)];
    }

    /**
     * Log SMS dispatch attempt (Termii/Twilio-ready when configured).
     */
    public static function sendSms(string $phone, string $message, ?int $reservationId = null, ?int $guestId = null): array
    {
        $clean = sanitize_phone($phone);
        $logId = Database::insert('communications_log', [
            'reservation_id' => $reservationId,
            'guest_id'       => $guestId,
            'channel'        => 'sms',
            'direction'      => 'outbound',
            'recipient'      => $clean,
            'subject'        => 'SMS Notification',
            'message_body'   => $message,
            'status'         => 'queued',
            'created_by'     => Auth::id() ?: null,
        ]);

        if (is_staging()) {
            Database::update('communications_log', [
                'status'            => 'prepared',
                'provider_response' => 'Staging mode: outbound SMS suppressed so real phone numbers are never contacted during testing.',
            ], 'id = ?', [$logId]);
            return ['ok' => false, 'log_id' => $logId, 'error' => 'Staging mode: live SMS delivery is suppressed.'];
        }

        if (Settings::get('sms_enabled', '0') !== '1' || Settings::get('sms_api_key', '') === '') {
            Database::update('communications_log', [
                'status'            => 'failed',
                'provider_response' => 'SMS provider is not configured in Admin Settings.',
            ], 'id = ?', [$logId]);
            return ['ok' => false, 'log_id' => $logId, 'error' => 'SMS gateway not configured in Admin Settings.'];
        }

        // Termii Nigeria SMS API integration
        $payload = [
            'to'      => ltrim($clean, '+'),
            'from'    => Settings::get('sms_sender_id', 'Brentford'),
            'sms'     => $message,
            'type'    => 'plain',
            'channel' => 'generic',
            'api_key' => Settings::get('sms_api_key', ''),
        ];
        $ch = curl_init('https://api.ng.termii.com/api/sms/send');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $ok = $code >= 200 && $code < 300;
        Database::update('communications_log', [
            'status'            => $ok ? 'sent' : 'failed',
            'provider_response' => substr((string)$resp, 0, 1000),
        ], 'id = ?', [$logId]);

        return ['ok' => $ok, 'log_id' => $logId, 'response' => $resp];
    }
}
