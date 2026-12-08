<?php
declare(strict_types=1);

class WhatsAppService
{
    public static function renderTemplate(string $templateKey, array $booking): string
    {
        $tpl = Database::fetch('SELECT * FROM whatsapp_templates WHERE template_key = ? AND is_active = 1', [$templateKey]);
        $body = $tpl ? str_replace('\n', "\n", (string)$tpl['body_template']) : self::fallbackBody($booking);

        $guestsTotal = (int)($booking['adults'] ?? 1) + (int)($booking['children'] ?? 0);
        $vars = [
            '{{hotel_name}}'          => Settings::get('hotel_name', 'Brentford Retro Apartments'),
            '{{hotel_address}}'       => Settings::get('official_address', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria'),
            '{{hotel_phone}}'         => Settings::get('phone_display', '0905 555 0267'),
            '{{checkin_time}}'        => Settings::get('checkin_time', '1:00 PM'),
            '{{checkout_time}}'       => Settings::get('checkout_time', '12:00 PM'),
            '{{booking_ref}}'         => (string)($booking['booking_ref'] ?? ''),
            '{{guest_name}}'          => (string)($booking['guest_name'] ?? ''),
            '{{guest_phone}}'         => (string)($booking['guest_phone'] ?? ''),
            '{{room_category}}'       => (string)($booking['category_name'] ?? ''),
            '{{room_number}}'         => !empty($booking['room_number']) ? 'Room ' . $booking['room_number'] : 'To be allocated',
            '{{check_in}}'            => format_date_human($booking['check_in_date'] ?? null),
            '{{check_out}}'           => format_date_human($booking['check_out_date'] ?? null),
            '{{nights}}'              => (string)($booking['nights'] ?? 1),
            '{{guests}}'              => (string)$guestsTotal,
            '{{nightly_rate}}'        => money($booking['nightly_rate'] ?? 0),
            '{{total_amount}}'        => money($booking['total_amount'] ?? 0),
            '{{deposit_required}}'    => money($booking['deposit_required'] ?? 0),
            '{{amount_paid}}'         => money($booking['amount_paid'] ?? 0),
            '{{balance_due}}'         => money($booking['balance_due'] ?? 0),
            '{{special_requests}}'    => !empty($booking['special_requests']) ? (string)$booking['special_requests'] : 'None',
            '{{bank_name}}'           => Settings::get('bank_name') ?: '(Provided by Reception)',
            '{{bank_account_name}}'   => Settings::get('bank_account_name', 'Brentford Retro Apartments'),
            '{{bank_account_number}}' => Settings::get('bank_account_number') ?: '(Provided by Reception)',
        ];

        return strtr($body, $vars);
    }

    public static function clickToChatUrl(string $recipientPhone, string $message): string
    {
        $digits = wa_digits($recipientPhone);
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }

    /**
     * Prepare guest-to-hotel WhatsApp link on new booking and record as 'prepared'
     * (NEVER falsely marked 'delivered').
     */
    public static function buildNewReservationLink(array $booking): string
    {
        $hotelWa = Settings::get('whatsapp_number', '+2348121016655');
        $message = self::renderTemplate('new_reservation', $booking);

        Database::insert('communications_log', [
            'reservation_id' => $booking['id'] ?? null,
            'guest_id'       => $booking['guest_id'] ?? null,
            'channel'        => 'whatsapp_click',
            'direction'      => 'outbound',
            'recipient'      => $hotelWa,
            'template_key'   => 'new_reservation',
            'subject'        => 'Guest Booking WhatsApp Message - ' . ($booking['booking_ref'] ?? ''),
            'message_body'   => $message,
            'status'         => 'prepared',
            'created_by'     => Auth::id() ?: null,
        ]);

        return self::clickToChatUrl($hotelWa, $message);
    }

    /**
     * Prepare admin-to-guest click-to-chat message and log honestly as 'prepared'.
     */
    public static function prepareAdminMessage(array $booking, string $templateKey, ?string $customMessage = null): array
    {
        $guestWa = $booking['guest_whatsapp'] ?: $booking['guest_phone'];
        $message = ($customMessage !== null && trim($customMessage) !== '')
            ? trim($customMessage)
            : self::renderTemplate($templateKey, $booking);

        $logId = Database::insert('communications_log', [
            'reservation_id' => $booking['id'],
            'guest_id'       => $booking['guest_id'],
            'channel'        => 'whatsapp_click',
            'direction'      => 'outbound',
            'recipient'      => $guestWa,
            'template_key'   => $templateKey,
            'subject'        => ucwords(str_replace('_', ' ', $templateKey)) . ' - ' . $booking['booking_ref'],
            'message_body'   => $message,
            'status'         => 'prepared',
            'created_by'     => Auth::id() ?: null,
        ]);

        Logger::activity('whatsapp_click_prepared', 'reservation', $booking['id'], "Prepared WhatsApp ({$templateKey}) for {$booking['booking_ref']}");

        return [
            'ok'      => true,
            'log_id'  => $logId,
            'url'     => self::clickToChatUrl($guestWa, $message),
            'message' => $message,
        ];
    }

    /**
     * Dispatch via official Meta WhatsApp Business Cloud API when configured & enabled.
     * Falls back cleanly with honest error status if not configured or API rejects.
     */
    public static function sendViaCloudApi(array $booking, string $templateKey, ?string $customBody = null): array
    {
        $enabled = Settings::get('whatsapp_api_enabled', '0') === '1';
        $phoneId = Settings::get('whatsapp_phone_number_id', '');
        $token   = Settings::get('whatsapp_access_token', '');
        $guestWa = wa_digits($booking['guest_whatsapp'] ?: $booking['guest_phone']);
        $body    = $customBody ?: self::renderTemplate($templateKey, $booking);

        $logId = Database::insert('communications_log', [
            'reservation_id' => $booking['id'] ?? null,
            'guest_id'       => $booking['guest_id'] ?? null,
            'channel'        => 'whatsapp_api',
            'direction'      => 'outbound',
            'recipient'      => '+' . $guestWa,
            'template_key'   => $templateKey,
            'subject'        => ucwords(str_replace('_', ' ', $templateKey)),
            'message_body'   => $body,
            'status'         => 'queued',
            'created_by'     => Auth::id() ?: null,
        ]);

        if (is_staging()) {
            $err = 'Automated WhatsApp Cloud API delivery is disabled in staging preview to prevent unintended real customer notifications. Click-to-Chat link prepared for safe inspection.';
            Database::update('communications_log', [
                'status'            => 'prepared',
                'provider_response' => $err,
            ], 'id = ?', [$logId]);
            return ['ok' => false, 'error' => $err, 'fallback_url' => self::clickToChatUrl($guestWa, $body)];
        }

        if (!$enabled || $phoneId === '' || $token === '') {
            $err = 'WhatsApp Business Cloud API is not configured. Use Click-to-Chat fallback or configure API credentials in Settings.';
            Database::update('communications_log', [
                'status'            => 'failed',
                'provider_response' => $err,
            ], 'id = ?', [$logId]);
            return ['ok' => false, 'error' => $err, 'fallback_url' => self::clickToChatUrl($guestWa, $body)];
        }

        $tpl = Database::fetch('SELECT * FROM whatsapp_templates WHERE template_key = ?', [$templateKey]);
        $endpoint = "https://graph.facebook.com/v20.0/{$phoneId}/messages";

        // Use approved Meta template if approved, otherwise session text message
        if ($tpl && (int)$tpl['is_approved'] === 1 && !empty($tpl['meta_template_name']) && $customBody === null) {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to'                => $guestWa,
                'type'              => 'template',
                'template'          => [
                    'name'     => $tpl['meta_template_name'],
                    'language' => ['code' => $tpl['language_code'] ?: 'en'],
                ],
            ];
        } else {
            $payload = [
                'messaging_product' => 'whatsapp',
                'to'                => $guestWa,
                'type'              => 'text',
                'text'              => ['preview_url' => false, 'body' => $body],
            ];
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr || $httpCode < 200 || $httpCode >= 300) {
            $errMsg = $curlErr ?: "HTTP {$httpCode}: {$resp}";
            Database::update('communications_log', [
                'status'            => 'failed',
                'provider_response' => substr($errMsg, 0, 1000),
            ], 'id = ?', [$logId]);
            Logger::error('WhatsApp API dispatch failed', ['log_id' => $logId, 'error' => $errMsg]);
            return ['ok' => false, 'error' => $errMsg, 'fallback_url' => self::clickToChatUrl($guestWa, $body)];
        }

        $decoded = json_decode((string)$resp, true) ?: [];
        $msgId = $decoded['messages'][0]['id'] ?? null;
        Database::update('communications_log', [
            'status'              => 'sent', // Only webhook upgrades to 'delivered' or 'read'
            'provider_message_id' => $msgId,
            'provider_response'   => substr((string)$resp, 0, 1000),
        ], 'id = ?', [$logId]);

        return ['ok' => true, 'log_id' => $logId, 'message_id' => $msgId];
    }

    /**
     * Handle incoming Meta WhatsApp webhook: update real delivery statuses and match incoming
     * guest replies to booking references (e.g. BRA-2026-0001).
     */
    public static function handleWebhook(array $payload): array
    {
        $updated = 0;
        $inbound = 0;
        foreach (($payload['entry'] ?? []) as $entry) {
            foreach (($entry['changes'] ?? []) as $change) {
                $val = $change['value'] ?? [];
                // Delivery status updates
                foreach (($val['statuses'] ?? []) as $st) {
                    $wamid = $st['id'] ?? '';
                    $status = $st['status'] ?? '';
                    if ($wamid && in_array($status, ['sent', 'delivered', 'read', 'failed'], true)) {
                        $updated += Database::update('communications_log', [
                            'status'            => $status,
                            'provider_response' => json_encode($st),
                        ], 'provider_message_id = ?', [$wamid]);
                    }
                }
                // Incoming guest messages + Booking Reference Recognition
                foreach (($val['messages'] ?? []) as $msg) {
                    $from = '+' . wa_digits((string)($msg['from'] ?? ''));
                    $text = (string)($msg['text']['body'] ?? '');
                    $resId = null;
                    $guestId = null;
                    if (preg_match('/BRA-\d{4}-\d{4}/i', $text, $m)) {
                        $found = ReservationEngine::getByRef(strtoupper($m[0]));
                        if ($found) {
                            $resId = (int)$found['id'];
                            $guestId = (int)$found['guest_id'];
                        }
                    }
                    if (!$guestId) {
                        $g = Database::fetch('SELECT id FROM guests WHERE phone = ? OR whatsapp_number = ? LIMIT 1', [$from, $from]);
                        if ($g) {
                            $guestId = (int)$g['id'];
                        }
                    }
                    Database::insert('communications_log', [
                        'reservation_id'      => $resId,
                        'guest_id'            => $guestId,
                        'channel'             => 'whatsapp_api',
                        'direction'           => 'inbound',
                        'recipient'           => $from,
                        'subject'             => $resId ? 'Inbound Reply (Booking Matched)' : 'Inbound WhatsApp Message',
                        'message_body'        => $text ?: '[Non-text message]',
                        'status'              => 'delivered',
                        'provider_message_id' => $msg['id'] ?? null,
                        'provider_response'   => json_encode($msg),
                    ]);
                    $inbound++;
                }
            }
        }
        return ['updated_statuses' => $updated, 'inbound_messages' => $inbound];
    }

    public static function connectionStatus(): array
    {
        $enabled = Settings::get('whatsapp_api_enabled', '0') === '1';
        $hasCreds = Settings::get('whatsapp_phone_number_id') !== '' && Settings::get('whatsapp_access_token') !== '';
        return [
            'click_to_chat_ready' => true,
            'api_enabled'         => $enabled,
            'api_configured'      => $hasCreds,
            'status_label'        => ($enabled && $hasCreds)
                ? 'Cloud API Active (with Click-to-Chat Fallback)'
                : 'Click-to-Chat Active (Cloud API Not Configured)',
            'hotel_number'        => Settings::get('whatsapp_number', '+2348121016655'),
        ];
    }

    private static function fallbackBody(array $b): string
    {
        return "New Hotel Reservation\nBooking Reference: {$b['booking_ref']}\nGuest: {$b['guest_name']}\nSuite: {$b['category_name']}\nCheck-in: {$b['check_in_date']}\nCheck-out: {$b['check_out_date']}\nTotal: " . money($b['total_amount'] ?? 0);
    }
}
