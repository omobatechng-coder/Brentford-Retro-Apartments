<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

$module = (string)($_GET['module'] ?? ($_GET['route'] ?? 'dashboard'));
$module = trim($module, '/') ?: 'dashboard';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// --- Logout ---
if ($module === 'logout') {
    Auth::logout();
    flash('info', 'You have been signed out securely.');
    redirect('/admin?module=login');
}

// --- Authentication, 2FA & Password Reset ---
if ($module === 'login') {
    if (Auth::check()) {
        redirect('/admin?module=dashboard');
    }
    $loginStep = (string)($_GET['step'] ?? 'credentials');
    if (!empty($_SESSION['pending_2fa_admin_id']) && time() <= (int)($_SESSION['pending_2fa_expires'] ?? 0)) {
        $loginStep = '2fa';
    }

    if ($method === 'POST') {
        verify_csrf();
        $act = (string)($_POST['action'] ?? 'login');

        if ($act === 'login') {
            $res = Auth::attempt((string)($_POST['identifier'] ?? ''), (string)($_POST['password'] ?? ''));
            if ($res['status'] === 'ok') {
                redirect('/admin?module=dashboard');
            }
            if ($res['status'] === '2fa_required') {
                flash('info', $res['message']);
                redirect('/admin?module=login&step=2fa');
            }
            flash('error', $res['message']);
            redirect('/admin?module=login');
        } elseif ($act === 'verify_2fa') {
            $res = Auth::verifyPending2FA((string)($_POST['totp_code'] ?? ''));
            if ($res['status'] === 'ok') {
                redirect('/admin?module=dashboard');
            }
            flash('error', $res['message']);
            redirect('/admin?module=login&step=2fa');
        } elseif ($act === 'request_reset') {
            $email = trim((string)($_POST['email'] ?? ''));
            $token = Auth::createPasswordReset($email);
            if ($token) {
                $resetUrl = app_url('admin?module=login&step=reset&token=' . rawurlencode($token));
                if (Settings::get('smtp_enabled', '0') === '1') {
                    Mailer::send($email, 'Password Reset - ' . Settings::get('hotel_name'), "Reset your administrator password here (valid 1 hour):\n{$resetUrl}");
                    flash('success', 'If the account exists, a password reset link has been sent via SMTP email.');
                } else {
                    // Honest notice when SMTP is not yet configured
                    Logger::error('Password reset generated while SMTP disabled for ' . $email);
                    flash('warning', 'SMTP email is not yet configured. Password reset token created (valid 1 hour). Ask a General Manager or configure SMTP in Settings.');
                }
            } else {
                flash('info', 'If an active administrator matches that email, a reset instruction has been generated.');
            }
            redirect('/admin?module=login');
        } elseif ($act === 'complete_reset') {
            $res = Auth::consumePasswordReset((string)($_POST['token'] ?? ''), (string)($_POST['new_password'] ?? ''));
            flash($res['ok'] ? 'success' : 'error', $res['message']);
            redirect('/admin?module=login');
        }
    }

    $flashes = pull_flashes();
    require VIEWS_PATH . '/admin/login.php';
    exit;
}

// --- Require Authenticated Administrator for All Other Modules ---
$currentAdmin = Auth::requireAuth();
$adminId = (int)$currentAdmin['id'];

function render_admin(string $viewFile, string $pageTitle, string $module, array $data = []): never
{
    extract($data, EXTR_SKIP);
    $flashes = pull_flashes();
    ob_start();
    require VIEWS_PATH . '/admin/' . $viewFile;
    $content = (string)ob_get_clean();
    require VIEWS_PATH . '/admin/layout.php';
    exit;
}

// --- Enforce Module-Level RBAC Permissions ---
$modulePermissions = [
    'dashboard'      => 'dashboard.view',
    'frontdesk'      => 'frontdesk.manage',
    'reservations'   => 'reservations.view',
    'calendar'       => 'calendar.view',
    'rooms'          => 'rooms.view',
    'rates'          => 'rates.manage',
    'housekeeping'   => 'housekeeping.manage',
    'maintenance'    => 'maintenance.manage',
    'guests'         => 'guests.view',
    'payments'       => 'payments.manage',
    'invoices'       => 'invoices.manage',
    'whatsapp'       => 'whatsapp.manage',
    'communications' => 'communications.manage',
    'media'          => 'media.manage',
    'homepage'       => 'homepage.manage',
    'cms'            => 'cms.manage',
    'cafe'           => 'cafe.manage',
    'amenities'      => 'amenities.manage',
    'offers'         => 'offers.manage',
    'feedback'       => 'feedback.manage',
    'enquiries'      => 'enquiries.manage',
    'seo'            => 'seo.manage',
    'analytics'      => 'analytics.view',
    'users'          => 'dashboard.view', // Own 2FA/password allowed; creating/managing others checks '*'
    'logs'           => 'dashboard.view',
    'settings'       => '*',
    'backups'        => '*',
];
if (isset($modulePermissions[$module])) {
    Auth::requirePermission($modulePermissions[$module]);
}

// ============================================================================
// HANDLE ALL POST MUTATIONS (CSRF-Protected)
// ============================================================================
if ($method === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    // --- FRONT DESK ---
    if ($module === 'frontdesk') {
        if ($action === 'quick_checkin') {
            $res = ReservationEngine::changeStatus((int)$_POST['reservation_id'], 'checked_in', 'Checked in at Front Desk', $adminId);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Guest checked in successfully.' : $res['error']);
        } elseif ($action === 'quick_checkout') {
            $res = ReservationEngine::changeStatus((int)$_POST['reservation_id'], 'checked_out', 'Checked out at Front Desk; housekeeping task created', $adminId);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Guest checked out and room queued for Housekeeping.' : $res['error']);
        } elseif ($action === 'transfer_room') {
            $res = ReservationEngine::transferRoom((int)$_POST['reservation_id'], (int)$_POST['new_physical_room_id'], 'Front desk room transfer', $adminId);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Guest transferred to new room.' : $res['error']);
        } elseif ($action === 'extend_stay') {
            $res = ReservationEngine::extendStay((int)$_POST['reservation_id'], (string)$_POST['new_check_out'], $adminId);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Stay extended and folio recalculated.' : $res['error']);
        } elseif ($action === 'walkin_booking') {
            $payload = $_POST + ['source' => 'walk_in'];
            $created = ReservationEngine::createReservation($payload, $adminId);
            if ($created['ok']) {
                if (!empty($_POST['checkin_now'])) {
                    ReservationEngine::changeStatus((int)$created['reservation']['id'], 'checked_in', 'Walk-in immediate check-in', $adminId);
                }
                flash('success', 'Walk-in booking ' . $created['reservation']['booking_ref'] . ' registered.');
            } else {
                flash('error', $created['error']);
            }
        } elseif ($action === 'add_note') {
            Database::insert('frontdesk_notes', [
                'note_date'  => date('Y-m-d'),
                'shift'      => (string)($_POST['shift'] ?? 'all_day'),
                'category'   => (string)($_POST['category'] ?? 'general'),
                'content'    => trim((string)$_POST['content']),
                'created_by' => $adminId,
            ]);
            Logger::activity('frontdesk_note_added', 'frontdesk', null, 'Posted daily operational note');
            flash('success', 'Operational note posted.');
        }
        redirect('/admin?module=frontdesk');
    }

    // --- RESERVATIONS ---
    if ($module === 'reservations') {
        Auth::requirePermission('reservations.manage');
        if ($action === 'create_reservation') {
            $created = ReservationEngine::createReservation($_POST, $adminId);
            if ($created['ok']) {
                flash('success', 'Reservation ' . $created['reservation']['booking_ref'] . ' created.');
                redirect('/admin?module=reservations&view_id=' . (int)$created['reservation']['id']);
            }
            flash('error', $created['error']);
        } elseif ($action === 'update_status') {
            $rid = (int)$_POST['reservation_id'];
            $res = ReservationEngine::changeStatus($rid, (string)$_POST['status'], trim((string)($_POST['notes'] ?? '')), $adminId);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Booking status updated.' : $res['error']);
            redirect('/admin?module=reservations&view_id=' . $rid);
        } elseif ($action === 'record_quick_payment') {
            Auth::requirePermission('payments.manage');
            $rid = (int)$_POST['reservation_id'];
            $res = PaymentService::record($_POST, $adminId);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? ($res['message'] ?? 'Payment recorded.') : $res['error']);
            redirect('/admin?module=reservations&view_id=' . $rid);
        } elseif ($action === 'expire_holds') {
            $cnt = ReservationEngine::expireStaleHolds();
            flash('info', "Expired {$cnt} stale unpaid temporary booking hold(s).");
        }
        redirect('/admin?module=reservations');
    }

    // --- ROOMS & INVENTORY ---
    if ($module === 'rooms') {
        Auth::requirePermission('rooms.manage');
        if ($action === 'save_category') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)$_POST['name']);
            $lines = array_values(array_filter(array_map('trim', explode("\n", (string)($_POST['amenities_lines'] ?? '')))));
            $data = [
                'name'                => $name,
                'code'                => strtoupper(trim((string)($_POST['code'] ?? 'RM'))),
                'base_rate'           => round((float)$_POST['base_rate'], 2),
                'weekend_rate'        => ($_POST['weekend_rate'] ?? '') !== '' ? round((float)$_POST['weekend_rate'], 2) : null,
                'max_occupancy'       => max(1, (int)($_POST['max_occupancy'] ?? 2)),
                'bed_configuration'   => trim((string)($_POST['bed_configuration'] ?? 'King bed')),
                'room_size_sqm'       => max(10, (int)($_POST['room_size_sqm'] ?? 32)),
                'deposit_percent'     => max(0, min(100, (float)($_POST['deposit_percent'] ?? 50))),
                'extra_guest_fee'     => max(0, (float)($_POST['extra_guest_fee'] ?? 0)),
                'breakfast_rate'      => max(0, (float)($_POST['breakfast_rate'] ?? 0)),
                'late_checkout_fee'   => max(0, (float)($_POST['late_checkout_fee'] ?? 0)),
                'bathroom_facilities' => trim((string)($_POST['bathroom_facilities'] ?? '')),
                'short_description'   => trim((string)$_POST['short_description']),
                'full_description'    => trim((string)$_POST['full_description']),
                'amenities_json'      => json_encode($lines, JSON_UNESCAPED_UNICODE),
                'verification_notes'  => trim((string)($_POST['verification_notes'] ?? '')) ?: null,
                'is_published'        => isset($_POST['is_published']) ? (int)$_POST['is_published'] : 1,
            ];
            if ($id > 0) {
                Database::update('room_categories', $data, 'id = ?', [$id]);
                Logger::activity('room_category_updated', 'room_category', $id, "Updated {$name} (" . money($data['base_rate']) . ")");
                flash('success', "{$name} updated immediately on the live website.");
                redirect('/admin?module=rooms&open_cat=' . $id);
            } else {
                $data['slug'] = slugify($name);
                $data['primary_media_id'] = !empty($_POST['primary_media_id']) ? (int)$_POST['primary_media_id'] : 1;
                $newId = Database::insert('room_categories', $data);
                Database::query('INSERT IGNORE INTO room_photos (category_id, media_id, is_primary, sort_order) VALUES (?, ?, 1, 1)', [$newId, $data['primary_media_id']]);
                Logger::activity('room_category_created', 'room_category', $newId, "Created suite category {$name}");
                flash('success', "Suite category {$name} created. Add physical room units below.");
                redirect('/admin?module=rooms&open_cat=' . $newId);
            }
        } elseif ($action === 'upload_room_photos') {
            $catId = (int)$_POST['category_id'];
            $files = $_FILES['photos'] ?? [];
            $uploaded = 0;
            if (!empty($files['name']) && is_array($files['name'])) {
                for ($i = 0; $i < count($files['name']); $i++) {
                    $single = [
                        'name'     => $files['name'][$i],
                        'type'     => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ];
                    $up = MediaManager::upload($single, 'rooms');
                    if ($up['ok']) {
                        Database::query('INSERT IGNORE INTO room_photos (category_id, media_id, is_primary, sort_order) VALUES (?, ?, 0, 10)', [$catId, $up['id']]);
                        $uploaded++;
                    }
                }
            }
            flash($uploaded > 0 ? 'success' : 'error', $uploaded > 0 ? "Uploaded and attached {$uploaded} photo(s)." : 'No valid images uploaded.');
            redirect('/admin?module=rooms&open_cat=' . $catId);
        } elseif ($action === 'attach_existing_photo') {
            $catId = (int)$_POST['category_id'];
            $mid = (int)$_POST['media_id'];
            Database::query('INSERT IGNORE INTO room_photos (category_id, media_id, is_primary, sort_order) VALUES (?, ?, 0, 10)', [$catId, $mid]);
            flash('success', 'Photograph attached to suite gallery.');
            redirect('/admin?module=rooms&open_cat=' . $catId);
        } elseif ($action === 'set_primary_room_photo') {
            $catId = (int)$_POST['category_id'];
            $mid = (int)$_POST['media_id'];
            Database::update('room_photos', ['is_primary' => 0], 'category_id = ?', [$catId]);
            Database::update('room_photos', ['is_primary' => 1], 'category_id = ? AND media_id = ?', [$catId, $mid]);
            Database::update('room_categories', ['primary_media_id' => $mid], 'id = ?', [$catId]);
            flash('success', 'Primary suite photograph updated.');
            redirect('/admin?module=rooms&open_cat=' . $catId);
        } elseif ($action === 'remove_room_photo') {
            $catId = (int)$_POST['category_id'];
            $mid = (int)$_POST['media_id'];
            Database::delete('room_photos', 'category_id = ? AND media_id = ?', [$catId, $mid]);
            $next = Database::fetchColumn('SELECT media_id FROM room_photos WHERE category_id = ? ORDER BY is_primary DESC, sort_order ASC LIMIT 1', [$catId]);
            Database::update('room_categories', ['primary_media_id' => $next ?: null], 'id = ?', [$catId]);
            flash('info', 'Photograph removed from suite gallery.');
            redirect('/admin?module=rooms&open_cat=' . $catId);
        } elseif ($action === 'add_unit') {
            $catId = (int)$_POST['category_id'];
            $roomNo = trim((string)$_POST['room_number']);
            try {
                $uid = Database::insert('physical_rooms', [
                    'category_id' => $catId,
                    'room_number' => $roomNo,
                    'floor_label' => trim((string)($_POST['floor_label'] ?? 'Floor 1')),
                    'status'      => 'clean_ready',
                    'is_bookable' => 1,
                    'notes'       => trim((string)($_POST['notes'] ?? '')) ?: null,
                ]);
                Logger::activity('physical_room_added', 'physical_room', $uid, "Added physical Room {$roomNo}");
                flash('success', "Physical Room {$roomNo} added to live inventory.");
            } catch (Throwable) {
                flash('error', "Room number {$roomNo} already exists.");
            }
            redirect('/admin?module=rooms&open_cat=' . $catId);
        } elseif ($action === 'delete_unit') {
            $uid = (int)$_POST['unit_id'];
            Database::delete('physical_rooms', 'id = ?', [$uid]);
            Logger::activity('physical_room_deleted', 'physical_room', $uid, "Deleted physical room #{$uid}");
            flash('info', 'Physical room removed from inventory.');
        }
        redirect('/admin?module=rooms');
    }

    // --- RATES & BLACKOUTS ---
    if ($module === 'rates') {
        if ($action === 'create_rate_rule') {
            $id = Database::insert('rate_rules', [
                'category_id'     => ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null,
                'name'            => trim((string)$_POST['name']),
                'rule_type'       => (string)$_POST['rule_type'],
                'promo_code'      => trim((string)($_POST['promo_code'] ?? '')) !== '' ? strtoupper(trim((string)$_POST['promo_code'])) : null,
                'adjustment_type' => (string)$_POST['adjustment_type'],
                'value'           => round((float)$_POST['value'], 2),
                'start_date'      => ($_POST['start_date'] ?? '') !== '' ? $_POST['start_date'] : null,
                'end_date'        => ($_POST['end_date'] ?? '') !== '' ? $_POST['end_date'] : null,
                'min_nights'      => max(1, (int)($_POST['min_nights'] ?? 1)),
                'is_active'       => 1,
            ]);
            Logger::activity('rate_rule_created', 'rate_rule', $id, 'Created rate rule ' . $_POST['name']);
            flash('success', 'Dynamic rate rule added.');
        } elseif ($action === 'delete_rate_rule') {
            Database::delete('rate_rules', 'id = ?', [(int)$_POST['id']]);
            flash('info', 'Rate rule removed.');
        } elseif ($action === 'create_blackout') {
            $id = Database::insert('blackout_dates', [
                'category_id'      => ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null,
                'physical_room_id' => ($_POST['physical_room_id'] ?? '') !== '' ? (int)$_POST['physical_room_id'] : null,
                'start_date'       => (string)$_POST['start_date'],
                'end_date'         => (string)$_POST['end_date'],
                'reason'           => trim((string)$_POST['reason']),
                'created_by'       => $adminId,
            ]);
            Logger::activity('blackout_created', 'blackout', $id, 'Added blackout ' . $_POST['start_date'] . ' to ' . $_POST['end_date']);
            flash('success', 'Blackout period saved.');
        } elseif ($action === 'delete_blackout') {
            Database::delete('blackout_dates', 'id = ?', [(int)$_POST['id']]);
            flash('info', 'Blackout period removed.');
        }
        redirect('/admin?module=rates');
    }

    // --- HOUSEKEEPING ---
    if ($module === 'housekeeping') {
        if ($action === 'update_room_status') {
            $rid = (int)$_POST['physical_room_id'];
            $st  = (string)$_POST['status'];
            $upd = ['status' => $st];
            if ($st === 'clean_ready') {
                $upd['last_cleaned_at'] = date('Y-m-d H:i:s');
                $upd['last_inspected_at'] = date('Y-m-d H:i:s');
                $upd['is_bookable'] = 1;
            } elseif (in_array($st, ['maintenance', 'out_of_service'], true)) {
                $upd['is_bookable'] = 0;
            }
            Database::update('physical_rooms', $upd, 'id = ?', [$rid]);
            Logger::activity('room_status_updated', 'physical_room', $rid, "Room #{$rid} marked {$st}");
            flash('success', 'Physical room status updated.');
        } elseif ($action === 'create_task') {
            $rid = (int)$_POST['physical_room_id'];
            $tid = Database::insert('housekeeping_tasks', [
                'physical_room_id' => $rid,
                'task_type'        => (string)$_POST['task_type'],
                'status'           => 'pending',
                'priority'         => (string)$_POST['priority'],
                'assigned_to'      => trim((string)$_POST['assigned_to']),
                'notes'            => trim((string)($_POST['notes'] ?? '')) ?: null,
                'created_by'       => $adminId,
            ]);
            Logger::activity('housekeeping_task_assigned', 'housekeeping', $tid, "Assigned housekeeping task #{$tid} on room #{$rid}");
            flash('success', 'Housekeeping task assigned.');
        } elseif ($action === 'update_task_status') {
            $tid = (int)$_POST['task_id'];
            $st  = (string)$_POST['status'];
            $task = Database::fetch('SELECT * FROM housekeeping_tasks WHERE id = ?', [$tid]);
            if ($task) {
                $upd = ['status' => $st];
                if ($st === 'in_progress') {
                    $upd['started_at'] = date('Y-m-d H:i:s');
                    Database::update('physical_rooms', ['status' => 'cleaning'], 'id = ?', [$task['physical_room_id']]);
                } elseif ($st === 'awaiting_inspection') {
                    Database::update('physical_rooms', ['status' => 'awaiting_inspection'], 'id = ?', [$task['physical_room_id']]);
                } elseif ($st === 'completed') {
                    $upd['completed_at'] = date('Y-m-d H:i:s');
                    $upd['inspected_by'] = $adminId;
                    $upd['inspected_at'] = date('Y-m-d H:i:s');
                    Database::update('physical_rooms', [
                        'status'            => 'clean_ready',
                        'last_cleaned_at'   => date('Y-m-d H:i:s'),
                        'last_inspected_at' => date('Y-m-d H:i:s'),
                        'is_bookable'       => 1,
                    ], 'id = ?', [$task['physical_room_id']]);
                }
                Database::update('housekeeping_tasks', $upd, 'id = ?', [$tid]);
                Logger::activity('housekeeping_task_updated', 'housekeeping', $tid, "Task #{$tid} -> {$st}");
                flash('success', 'Housekeeping task and room status updated.');
            }
        }
        redirect('/admin?module=housekeeping');
    }

    // --- MAINTENANCE ---
    if ($module === 'maintenance') {
        if ($action === 'create_ticket') {
            $rid = (int)$_POST['physical_room_id'];
            $blocks = !empty($_POST['blocks_booking']) ? 1 : 0;
            $photoId = null;
            if (!empty($_FILES['fault_photo']['tmp_name'])) {
                $up = MediaManager::upload($_FILES['fault_photo'], 'general', 'Maintenance Fault - ' . $_POST['title']);
                if ($up['ok']) $photoId = $up['id'];
            }
            $tid = Database::insert('maintenance_tickets', [
                'physical_room_id' => $rid,
                'title'            => trim((string)$_POST['title']),
                'description'      => trim((string)$_POST['description']),
                'priority'         => (string)$_POST['priority'],
                'status'           => trim((string)($_POST['assigned_to'] ?? '')) !== '' ? 'assigned' : 'reported',
                'photo_media_id'   => $photoId,
                'assigned_to'      => trim((string)($_POST['assigned_to'] ?? '')) ?: null,
                'blocks_booking'   => $blocks,
                'reported_by'      => $adminId,
            ]);
            if ($blocks) {
                Database::update('physical_rooms', ['status' => 'maintenance', 'is_bookable' => 0], 'id = ?', [$rid]);
            }
            Logger::activity('maintenance_reported', 'maintenance', $tid, "Reported fault on room #{$rid}: " . $_POST['title']);
            flash('success', 'Maintenance ticket logged' . ($blocks ? ' and room blocked from booking.' : '.'));
        } elseif ($action === 'update_ticket') {
            $tid = (int)$_POST['ticket_id'];
            $st  = (string)$_POST['status'];
            $tk  = Database::fetch('SELECT * FROM maintenance_tickets WHERE id = ?', [$tid]);
            if ($tk) {
                $upd = [
                    'status'           => $st,
                    'resolution_notes' => trim((string)($_POST['resolution_notes'] ?? '')) ?: null,
                ];
                if ($st === 'resolved') {
                    $upd['resolved_at'] = date('Y-m-d H:i:s');
                    $upd['inspected_by'] = $adminId;
                    Database::update('physical_rooms', ['status' => 'clean_ready', 'is_bookable' => 1], 'id = ?', [$tk['physical_room_id']]);
                }
                Database::update('maintenance_tickets', $upd, 'id = ?', [$tid]);
                Logger::activity('maintenance_updated', 'maintenance', $tid, "Ticket #{$tid} -> {$st}");
                flash('success', $st === 'resolved' ? 'Maintenance resolved and room returned to Clean & Ready inventory.' : 'Ticket updated.');
            }
        }
        redirect('/admin?module=maintenance');
    }

    // --- GUESTS (CRM + NDPA) ---
    if ($module === 'guests') {
        Auth::requirePermission('guests.manage');
        if ($action === 'update_guest') {
            $gid = (int)$_POST['id'];
            Database::update('guests', [
                'full_name'   => trim((string)$_POST['full_name']),
                'phone'       => sanitize_phone((string)$_POST['phone']),
                'email'       => trim((string)($_POST['email'] ?? '')) ?: null,
                'id_number'   => trim((string)($_POST['id_number'] ?? '')) ?: null,
                'preferences' => trim((string)($_POST['preferences'] ?? '')) ?: null,
                'notes'       => trim((string)($_POST['notes'] ?? '')) ?: null,
                'vip_flag'    => !empty($_POST['vip_flag']) ? 1 : 0,
            ], 'id = ?', [$gid]);
            Logger::activity('guest_updated', 'guest', $gid, "Updated guest profile #{$gid}");
            flash('success', 'Guest profile saved.');
            redirect('/admin?module=guests&guest_id=' . $gid);
        } elseif ($action === 'anonymize_guest') {
            $gid = (int)$_POST['guest_id'];
            Database::update('guests', [
                'full_name'       => 'Anonymized Guest #' . $gid,
                'email'           => null,
                'phone'           => 'REDACTED-' . $gid,
                'whatsapp_number' => null,
                'id_type'         => null,
                'id_number'       => null,
                'preferences'     => null,
                'notes'           => 'Anonymized per NDPA 2023 request on ' . date('Y-m-d'),
                'anonymized_at'   => date('Y-m-d H:i:s'),
            ], 'id = ?', [$gid]);
            Logger::activity('guest_ndpa_anonymized', 'guest', $gid, "Anonymized personal data for guest #{$gid}");
            flash('success', 'Guest personal identifiers anonymized in compliance with NDPA 2023.');
        }
        redirect('/admin?module=guests');
    }

    // --- PAYMENTS ---
    if ($module === 'payments') {
        if ($action === 'record_payment') {
            $res = PaymentService::record($_POST, $adminId);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? ($res['message'] ?? 'Payment recorded.') : $res['error']);
        } elseif ($action === 'verify_payment') {
            $res = PaymentService::verifyPayment((int)$_POST['payment_id'], $adminId, true);
            flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Payment verified, receipt generated, and reservation confirmed.' : $res['error']);
        }
        redirect('/admin?module=payments');
    }

    // --- INVOICES ---
    if ($module === 'invoices') {
        if ($action === 'issue_invoice') {
            $inv = InvoiceService::issueForReservation((int)$_POST['reservation_id'], 'invoice', null, $adminId);
            flash($inv ? 'success' : 'error', $inv ? "Invoice {$inv['invoice_number']} generated." : 'Failed to generate invoice.');
        }
        redirect('/admin?module=invoices');
    }

    // --- WHATSAPP ---
    if ($module === 'whatsapp') {
        if ($action === 'dispatch_whatsapp') {
            $booking = ReservationEngine::getById((int)$_POST['reservation_id']);
            if (!$booking) {
                flash('error', 'Select a valid reservation.');
            } else {
                $tplKey = (string)$_POST['template_key'];
                $custom = trim((string)($_POST['custom_body'] ?? '')) ?: null;
                if (($_POST['mode'] ?? 'click') === 'api') {
                    $r = WhatsAppService::sendViaCloudApi($booking, $tplKey, $custom);
                    if ($r['ok']) {
                        flash('success', 'Message dispatched via WhatsApp Cloud API (status: Sent, awaiting webhook delivery confirmation).');
                    } else {
                        $_SESSION['last_admin_wa_url'] = $r['fallback_url'];
                        flash('warning', $r['error'] . ' Click-to-chat fallback link prepared below.');
                    }
                } else {
                    $prep = WhatsAppService::prepareAdminMessage($booking, $tplKey, $custom);
                    $_SESSION['last_admin_wa_url'] = $prep['url'];
                    flash('success', 'WhatsApp message prepared and logged.');
                }
            }
        } elseif ($action === 'save_template') {
            Database::update('whatsapp_templates', [
                'meta_template_name' => trim((string)$_POST['meta_template_name']) ?: null,
                'is_approved'        => (int)$_POST['is_approved'],
                'body_template'      => str_replace("\r\n", "\n", (string)$_POST['body_template']),
            ], 'id = ?', [(int)$_POST['id']]);
            flash('success', 'WhatsApp template updated.');
        }
        redirect('/admin?module=whatsapp');
    }

    // --- COMMUNICATIONS ---
    if ($module === 'communications') {
        if ($action === 'send_comm') {
            $ch = (string)$_POST['channel'];
            if ($ch === 'email') {
                $r = Mailer::send((string)$_POST['recipient'], (string)$_POST['subject'], (string)$_POST['message_body']);
            } else {
                $r = Mailer::sendSms((string)$_POST['recipient'], (string)$_POST['message_body']);
            }
            flash($r['ok'] ? 'success' : 'warning', $r['ok'] ? 'Notification sent.' : ($r['error'] ?? 'Delivery failed (logged honestly).'));
        }
        redirect('/admin?module=communications');
    }

    // --- MEDIA LIBRARY ---
    if ($module === 'media') {
        if ($action === 'upload_media') {
            $files = $_FILES['files'] ?? [];
            $tag = (string)($_POST['section_tag'] ?? 'general');
            $title = trim((string)($_POST['title'] ?? ''));
            $alt = trim((string)($_POST['alt_text'] ?? ''));
            $okCnt = 0; $errMsgs = [];
            if (!empty($files['name']) && is_array($files['name'])) {
                for ($i = 0; $i < count($files['name']); $i++) {
                    $single = [
                        'name'     => $files['name'][$i],
                        'type'     => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ];
                    $r = MediaManager::upload($single, $tag, $title, $alt);
                    if ($r['ok']) $okCnt++; else $errMsgs[] = $r['error'];
                }
            }
            if ($okCnt > 0) flash('success', "Uploaded and optimized {$okCnt} image(s) with WebP & thumbnails.");
            foreach ($errMsgs as $em) flash('error', $em);
        } elseif ($action === 'update_media_meta') {
            Database::update('media_library', [
                'title'       => trim((string)$_POST['title']),
                'alt_text'    => trim((string)$_POST['alt_text']),
                'section_tag' => (string)$_POST['section_tag'],
                'focal_x'     => max(0, min(100, (int)($_POST['focal_x'] ?? 50))),
                'focal_y'     => max(0, min(100, (int)($_POST['focal_y'] ?? 50))),
                'is_visible'  => !empty($_POST['is_visible']) ? 1 : 0,
            ], 'id = ?', [(int)$_POST['id']]);
            flash('success', 'Image metadata & focal point updated.');
        } elseif ($action === 'replace_media') {
            $r = MediaManager::replace((int)$_POST['id'], $_FILES['replacement_file'] ?? []);
            flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Image replaced in place! All sections referencing this image updated automatically.' : $r['error']);
        } elseif ($action === 'delete_media') {
            $r = MediaManager::delete((int)$_POST['id']);
            flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Image deleted safely with zero broken references.' : $r['error']);
        } elseif ($action === 'reorder_media') {
            $ids = array_filter(array_map('intval', explode(',', (string)($_POST['order_ids'] ?? ''))));
            foreach (array_values($ids) as $idx => $mid) {
                Database::update('media_library', ['sort_order' => $idx + 1], 'id = ?', [$mid]);
            }
            if (is_ajax_request()) json_response(['ok' => true]);
            flash('success', 'Media order updated.');
        }
        redirect('/admin?module=media');
    }

    // --- HOMEPAGE & HERO MANAGER ---
    if ($module === 'homepage') {
        if ($action === 'save_hero_slide') {
            $id = (int)($_POST['id'] ?? 0);
            if (!empty($_POST['delete_slide']) && $id > 0) {
                Database::delete('hero_slides', 'id = ?', [$id]);
                Logger::activity('hero_slide_deleted', 'hero', $id, "Deleted hero slide #{$id}");
                flash('info', 'Hero slide deleted.');
                redirect('/admin?module=homepage');
            }
            $mediaId = (int)($_POST['media_id'] ?? 1);
            if (!empty($_FILES['new_hero_image']['tmp_name'])) {
                $up = MediaManager::upload($_FILES['new_hero_image'], 'hero', (string)$_POST['headline']);
                if ($up['ok']) {
                    $mediaId = $up['id'];
                } else {
                    flash('error', $up['error']);
                    redirect('/admin?module=homepage');
                }
            }
            $data = [
                'eyebrow'            => trim((string)($_POST['eyebrow'] ?? '')),
                'headline'           => trim((string)$_POST['headline']),
                'subheadline'        => trim((string)($_POST['subheadline'] ?? '')),
                'cta_primary_text'   => trim((string)($_POST['cta_primary_text'] ?? '')),
                'cta_primary_url'    => trim((string)($_POST['cta_primary_url'] ?? '/reservations')),
                'cta_secondary_text' => trim((string)($_POST['cta_secondary_text'] ?? '')),
                'cta_secondary_url'  => trim((string)($_POST['cta_secondary_url'] ?? '/rooms')),
                'media_id'           => $mediaId,
                'overlay_opacity'    => max(0.1, min(0.85, (float)($_POST['overlay_opacity'] ?? 0.48))),
                'is_active'          => (int)($_POST['is_active'] ?? 1),
                'sort_order'         => (int)($_POST['sort_order'] ?? 1),
            ];
            if ($id > 0) {
                Database::update('hero_slides', $data, 'id = ?', [$id]);
                Logger::activity('hero_slide_updated', 'hero', $id, "Updated hero slide #{$id} (media #{$mediaId})");
                flash('success', 'Hero slide updated live on homepage!');
            } else {
                $newId = Database::insert('hero_slides', $data);
                Logger::activity('hero_slide_created', 'hero', $newId, "Added hero slide #{$newId}");
                flash('success', 'New hero slide added to homepage carousel.');
            }
        } elseif ($action === 'save_section') {
            Database::update('homepage_sections', [
                'heading'      => trim((string)$_POST['heading']),
                'subheading'   => trim((string)($_POST['subheading'] ?? '')) ?: null,
                'sort_order'   => (int)$_POST['sort_order'],
                'is_published' => (int)$_POST['is_published'],
            ], 'id = ?', [(int)$_POST['id']]);
            flash('success', 'Homepage section updated.');
        } elseif ($action === 'save_homepage_copy') {
            Settings::setMany([
                'homepage_story_heading'   => trim((string)$_POST['homepage_story_heading']),
                'homepage_story_body'      => trim((string)$_POST['homepage_story_body']),
                'homepage_about_quote'     => trim((string)$_POST['homepage_about_quote']),
                'homepage_quote'           => trim((string)$_POST['homepage_quote']),
                'about_media_id'           => (string)(int)$_POST['about_media_id'],
                'about_secondary_media_id' => (string)(int)($_POST['about_secondary_media_id'] ?? 2),
                'logo_media_id'            => (string)(int)$_POST['logo_media_id'],
            ], 'cms');
            Logger::activity('homepage_copy_updated', 'cms', 'homepage', 'Updated homepage story and brand images');
            flash('success', 'Homepage story, quote, and images published.');
        } elseif ($action === 'create_custom_section') {
            $heading = trim((string)$_POST['heading']);
            Database::insert('homepage_sections', [
                'section_key'  => 'custom_' . slugify($heading) . '_' . rand(10, 99),
                'section_type' => 'custom',
                'eyebrow'      => trim((string)($_POST['eyebrow'] ?? '')) ?: null,
                'heading'      => $heading,
                'body_html'    => trim((string)$_POST['body_html']),
                'media_id'     => ($_POST['media_id'] ?? '') !== '' ? (int)$_POST['media_id'] : null,
                'cta_text'     => trim((string)($_POST['cta_text'] ?? '')) ?: null,
                'cta_url'      => trim((string)($_POST['cta_url'] ?? '')) ?: null,
                'is_published' => 1,
                'sort_order'   => 99,
            ]);
            flash('success', 'Custom section added to homepage.');
        }
        redirect('/admin?module=homepage');
    }

    // --- CMS PAGES, GALLERY & FAQS ---
    if ($module === 'cms') {
        if ($action === 'save_page') {
            Database::update('website_pages', [
                'title'         => trim((string)$_POST['title']),
                'subtitle'      => trim((string)($_POST['subtitle'] ?? '')),
                'hero_media_id' => (int)$_POST['hero_media_id'],
                'body_html'     => (string)$_POST['body_html'],
                'updated_by'    => $adminId,
            ], 'id = ?', [(int)$_POST['id']]);
            Logger::activity('cms_page_updated', 'page', $_POST['id'], 'Updated CMS page ' . $_POST['title']);
            flash('success', 'Page published live.');
        } elseif ($action === 'add_gallery_item') {
            Database::insert('gallery_items', [
                'media_id'   => (int)$_POST['media_id'],
                'category'   => (string)$_POST['category'],
                'caption'    => trim((string)$_POST['caption']),
                'is_visible' => 1,
            ]);
            flash('success', 'Photo added to gallery.');
        } elseif ($action === 'delete_gallery_item') {
            Database::delete('gallery_items', 'id = ?', [(int)$_POST['id']]);
            flash('info', 'Gallery item removed.');
        } elseif ($action === 'add_faq') {
            Database::insert('faqs', [
                'category'     => trim((string)$_POST['category']),
                'question'     => trim((string)$_POST['question']),
                'answer'       => trim((string)$_POST['answer']),
                'is_published' => 1,
            ]);
            flash('success', 'FAQ added.');
        } elseif ($action === 'delete_faq') {
            Database::delete('faqs', 'id = ?', [(int)$_POST['id']]);
            flash('info', 'FAQ deleted.');
        }
        redirect('/admin?module=cms');
    }

    // --- CAFÉ ---
    if ($module === 'cafe') {
        if ($action === 'save_cafe_settings') {
            Settings::setMany([
                'cafe_hours'         => trim((string)$_POST['cafe_hours']),
                'cafe_intro'         => trim((string)$_POST['cafe_intro']),
                'cafe_hero_media_id' => (string)(int)$_POST['cafe_hero_media_id'],
            ], 'cafe');
            flash('success', 'Café presentation & hours updated.');
        } elseif ($action === 'add_cafe_category') {
            Database::insert('cafe_categories', ['name' => trim((string)$_POST['name']), 'description' => trim((string)($_POST['description'] ?? ''))]);
            flash('success', 'Menu category added.');
        } elseif ($action === 'delete_cafe_category') {
            Database::delete('cafe_categories', 'id = ?', [(int)$_POST['id']]);
            flash('info', 'Category deleted.');
        } elseif ($action === 'add_cafe_item') {
            Database::insert('cafe_items', [
                'category_id'      => (int)$_POST['category_id'],
                'name'             => trim((string)$_POST['name']),
                'description'      => trim((string)($_POST['description'] ?? '')),
                'price'            => round((float)$_POST['price'], 2),
                'media_id'         => ($_POST['media_id'] ?? '') !== '' ? (int)$_POST['media_id'] : null,
                'is_daily_special' => !empty($_POST['is_daily_special']) ? 1 : 0,
                'is_available'     => 1,
            ]);
            flash('success', 'Menu item published.');
        } elseif ($action === 'toggle_cafe_item') {
            Database::query('UPDATE cafe_items SET is_available = IF(is_available = 1, 0, 1) WHERE id = ?', [(int)$_POST['id']]);
            flash('info', 'Item availability toggled.');
        } elseif ($action === 'delete_cafe_item') {
            Database::delete('cafe_items', 'id = ?', [(int)$_POST['id']]);
            flash('info', 'Menu item removed.');
        }
        redirect('/admin?module=cafe');
    }

    // --- AMENITIES ---
    if ($module === 'amenities') {
        if ($action === 'save_amenity') {
            $id = (int)($_POST['id'] ?? 0);
            if (!empty($_POST['delete_amenity']) && $id > 0) {
                Database::delete('amenities', 'id = ?', [$id]);
                flash('info', 'Amenity removed.');
                redirect('/admin?module=amenities');
            }
            $data = [
                'name'              => trim((string)$_POST['name']),
                'icon_key'          => (string)($_POST['icon_key'] ?? 'star'),
                'short_description' => trim((string)$_POST['short_description']),
                'full_description'  => trim((string)$_POST['short_description']),
                'media_id'          => ($_POST['media_id'] ?? '') !== '' ? (int)$_POST['media_id'] : null,
                'is_active'         => (int)($_POST['is_active'] ?? 1),
                'is_verified'       => (int)($_POST['is_verified'] ?? 1),
                'sort_order'        => (int)($_POST['sort_order'] ?? 1),
            ];
            if ($id > 0) {
                Database::update('amenities', $data, 'id = ?', [$id]);
                flash('success', 'Amenity updated.');
            } else {
                Database::insert('amenities', $data);
                flash('success', 'Amenity added.');
            }
        }
        redirect('/admin?module=amenities');
    }

    // --- SPECIAL OFFERS ---
    if ($module === 'offers') {
        if ($action === 'create_offer') {
            $title = trim((string)$_POST['title']);
            Database::insert('special_offers', [
                'slug'        => slugify($title) . '-' . rand(10, 99),
                'title'       => $title,
                'badge'       => trim((string)($_POST['badge'] ?? '')) ?: 'Special Offer',
                'summary'     => trim((string)$_POST['summary']),
                'details'     => trim((string)$_POST['details']),
                'promo_code'  => trim((string)($_POST['promo_code'] ?? '')) ?: null,
                'media_id'    => (int)($_POST['media_id'] ?? 1),
                'valid_from'  => ($_POST['valid_from'] ?? '') !== '' ? $_POST['valid_from'] : null,
                'valid_until' => ($_POST['valid_until'] ?? '') !== '' ? $_POST['valid_until'] : null,
                'is_active'   => 1,
            ]);
            flash('success', 'Special offer published.');
        } elseif ($action === 'toggle_offer') {
            Database::query('UPDATE special_offers SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?', [(int)$_POST['id']]);
            flash('info', 'Offer status toggled.');
        } elseif ($action === 'delete_offer') {
            Database::delete('special_offers', 'id = ?', [(int)$_POST['id']]);
            flash('info', 'Offer removed.');
        }
        redirect('/admin?module=offers');
    }

    // --- FEEDBACK & COMPLAINTS ---
    if ($module === 'feedback') {
        if ($action === 'moderate_feedback') {
            $fid = (int)$_POST['id'];
            $isVerified = !empty($_POST['is_verified_stay']) ? 1 : 0;
            $showTest   = ($isVerified && !empty($_POST['show_as_testimonial'])) ? 1 : 0;
            $status     = (string)$_POST['status'];
            Database::update('guest_feedback', [
                'status'              => $status,
                'assigned_to'         => trim((string)($_POST['assigned_to'] ?? '')) ?: null,
                'management_response' => trim((string)($_POST['management_response'] ?? '')) ?: null,
                'is_verified_stay'    => $isVerified,
                'show_as_testimonial' => $showTest,
                'resolved_at'         => $status === 'resolved' ? date('Y-m-d H:i:s') : null,
            ], 'id = ?', [$fid]);
            Logger::activity('feedback_moderated', 'feedback', $fid, "Feedback #{$fid} -> {$status}");
            flash('success', 'Guest feedback updated.');
        }
        redirect('/admin?module=feedback');
    }

    // --- ENQUIRIES ---
    if ($module === 'enquiries') {
        if ($action === 'update_enquiry') {
            Database::update('enquiries', [
                'status'      => (string)$_POST['status'],
                'admin_notes' => trim((string)($_POST['admin_notes'] ?? '')) ?: null,
                'assigned_to' => $adminId,
            ], 'id = ?', [(int)$_POST['id']]);
            flash('success', 'Enquiry updated.');
        }
        redirect('/admin?module=enquiries');
    }

    // --- SEO & LOCATION ---
    if ($module === 'seo') {
        if ($action === 'save_seo_integrations') {
            Settings::setMany([
                'ga_measurement_id'     => trim((string)$_POST['ga_measurement_id']),
                'gsc_verification_code' => trim((string)$_POST['gsc_verification_code']),
                'google_review_url'     => trim((string)$_POST['google_review_url']),
            ], 'seo');
            flash('success', 'SEO & Google integrations updated.');
        } elseif ($action === 'save_location') {
            Settings::setMany([
                'official_address' => trim((string)$_POST['official_address']),
                'map_embed_query'  => trim((string)$_POST['map_embed_query']),
                'map_lat'          => trim((string)$_POST['map_lat']),
                'map_lng'          => trim((string)$_POST['map_lng']),
            ], 'location');
            flash('success', 'Official address & Google Maps coordinates updated site-wide.');
        } elseif ($action === 'save_page_seo') {
            Database::update('seo_metadata', [
                'meta_title'       => trim((string)$_POST['meta_title']),
                'meta_description' => trim((string)$_POST['meta_description']),
                'og_media_id'      => (int)$_POST['og_media_id'],
            ], 'id = ?', [(int)$_POST['id']]);
            flash('success', 'Page SEO metadata saved.');
        }
        redirect('/admin?module=seo');
    }

    // --- USERS & 2FA ---
    if ($module === 'users') {
        if ($action === 'start_enable_2fa') {
            $_SESSION['setup_totp_secret'] = Auth::generateTotpSecret();
            flash('info', 'Scan or enter the secret key in your authenticator app and enter the 6-digit code below.');
        } elseif ($action === 'confirm_enable_2fa') {
            $sec = (string)($_SESSION['setup_totp_secret'] ?? '');
            if ($sec && Auth::verifyTotp($sec, (string)$_POST['totp_code'])) {
                Database::update('admins', ['totp_secret' => $sec, 'totp_enabled' => 1], 'id = ?', [$adminId]);
                unset($_SESSION['setup_totp_secret']);
                Logger::activity('2fa_enabled', 'admin', $adminId, 'Enabled TOTP 2FA');
                flash('success', 'Two-factor authentication is now active on your account.');
            } else {
                flash('error', 'Invalid 6-digit code. Check device clock and try again.');
            }
        } elseif ($action === 'disable_2fa') {
            Database::update('admins', ['totp_secret' => null, 'totp_enabled' => 0], 'id = ?', [$adminId]);
            Logger::activity('2fa_disabled', 'admin', $adminId, 'Disabled TOTP 2FA');
            flash('warning', 'Two-factor authentication disabled.');
        } elseif ($action === 'change_my_password') {
            $cur = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            if (!password_verify($cur, $currentAdmin['password_hash'])) {
                flash('error', 'Current password is incorrect.');
            } elseif (strlen($new) < 10) {
                flash('error', 'New password must be at least 10 characters.');
            } else {
                Database::update('admins', ['password_hash' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$adminId]);
                Logger::activity('password_changed', 'admin', $adminId, 'Changed own administrator password');
                flash('success', 'Password updated successfully.');
            }
        } elseif ($action === 'create_admin') {
            Auth::requirePermission('*');
            $pass = (string)($_POST['password'] ?? '');
            if (strlen($pass) < 10) {
                flash('error', 'Password must be at least 10 characters.');
            } else {
                try {
                    $newId = Database::insert('admins', [
                        'role_id'       => (int)$_POST['role_id'],
                        'full_name'     => trim((string)$_POST['full_name']),
                        'username'      => trim((string)$_POST['username']),
                        'email'         => trim((string)$_POST['email']),
                        'password_hash' => password_hash($pass, PASSWORD_DEFAULT),
                        'is_active'     => 1,
                    ]);
                    Logger::activity('admin_created', 'admin', $newId, 'Created administrator ' . $_POST['username']);
                    flash('success', 'New administrator account created.');
                } catch (Throwable) {
                    flash('error', 'Username or email is already in use.');
                }
            }
        } elseif ($action === 'toggle_admin_active') {
            Auth::requirePermission('*');
            $tid = (int)$_POST['id'];
            if ($tid !== $adminId) {
                Database::query('UPDATE admins SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?', [$tid]);
                Logger::activity('admin_status_toggled', 'admin', $tid, "Toggled active status for admin #{$tid}");
                flash('success', 'Administrator account status updated.');
            }
        }
        redirect('/admin?module=users');
    }

    // --- SYSTEM SETTINGS ---
    if ($module === 'settings') {
        if ($action === 'save_settings') {
            foreach (($_POST['s'] ?? []) as $k => $v) {
                Settings::set((string)$k, trim((string)$v));
            }
            foreach (($_POST['secret'] ?? []) as $sk => $sv) {
                if (trim((string)$sv) !== '') {
                    Settings::set((string)$sk, trim((string)$sv), 'secrets', 1);
                }
            }
            Logger::activity('settings_updated', 'system', 'settings', 'Updated system settings');
            flash('success', 'All system settings saved.');
        }
        redirect('/admin?module=settings');
    }

    // --- BACKUPS ---
    if ($module === 'backups') {
        if ($action === 'create_backup') {
            $r = BackupService::createBackup('manual', trim((string)($_POST['notes'] ?? '')) ?: null, $adminId);
            flash($r['ok'] ? 'success' : 'error', $r['ok'] ? "SQL Backup created: {$r['filename']}" : $r['error']);
        } elseif ($action === 'restore_backup') {
            $r = BackupService::restoreBackup((int)$_POST['id'], $adminId);
            flash($r['ok'] ? 'success' : 'error', $r['ok'] ? "Database restored cleanly from {$r['filename']} (pre-restore snapshot saved)." : $r['error']);
        } elseif ($action === 'reset_staging_data' && is_staging()) {
            $pdo = Database::pdo();
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach (['reservations', 'reservation_history', 'guests', 'payments', 'invoices', 'housekeeping_tasks', 'maintenance_tickets', 'frontdesk_notes', 'guest_feedback', 'enquiries', 'communications_log', 'activity_logs', 'visitor_analytics', 'rate_rules', 'blackout_dates', 'special_offers', 'cafe_items'] as $tbl) {
                $pdo->exec("TRUNCATE TABLE `{$tbl}`");
            }
            $pdo->exec("UPDATE physical_rooms SET status = 'clean_ready', is_bookable = 1");
            $pdo->exec("UPDATE room_categories SET base_rate = 70000 WHERE id = 1");
            $pdo->exec("UPDATE room_categories SET base_rate = 100000 WHERE id = 2");
            $pdo->exec("UPDATE room_categories SET base_rate = 150000 WHERE id = 3");
            $pdo->exec("UPDATE room_categories SET base_rate = 200000 WHERE id = 4");
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
            Settings::flush();
            Logger::activity('staging_reset', 'system', 'staging', 'Reset staging test data to clean baseline', $adminId);
            flash('success', 'Staging test data has been reset cleanly to the initial Brentford Retro Apartments baseline.');
        }
        redirect('/admin?module=backups');
    }
}

// ============================================================================
// HANDLE GET VIEWS & DOWNLOADS
// ============================================================================
switch ($module) {
    case 'dashboard':
        ReservationEngine::expireStaleHolds();
        $overview = AnalyticsService::operationalOverview();
        $recentReservations = Database::fetchAll(
            'SELECT r.*, g.full_name AS guest_name, g.phone AS guest_phone, rc.name AS category_name, pr.room_number
             FROM reservations r
             JOIN guests g ON g.id = r.guest_id
             JOIN room_categories rc ON rc.id = r.room_category_id
             LEFT JOIN physical_rooms pr ON pr.id = r.physical_room_id
             ORDER BY r.created_at DESC LIMIT 8'
        );
        $physicalRooms = Database::fetchAll(
            'SELECT pr.*, rc.name AS category_name FROM physical_rooms pr JOIN room_categories rc ON rc.id = pr.category_id ORDER BY pr.room_number ASC'
        );
        $recentLogs = Database::fetchAll(
            'SELECT al.*, a.full_name AS admin_name FROM activity_logs al LEFT JOIN admins a ON a.id = al.admin_id ORDER BY al.created_at DESC LIMIT 8'
        );
        render_admin('dashboard.php', 'Operational Overview', 'dashboard', compact('overview', 'recentReservations', 'physicalRooms', 'recentLogs'));

    case 'frontdesk':
        $today = date('Y-m-d');
        $arrivals = Database::fetchAll(
            "SELECT r.*, g.full_name AS guest_name, g.phone AS guest_phone, rc.name AS category_name, pr.room_number, pr.status AS physical_room_status
             FROM reservations r JOIN guests g ON g.id = r.guest_id JOIN room_categories rc ON rc.id = r.room_category_id LEFT JOIN physical_rooms pr ON pr.id = r.physical_room_id
             WHERE r.check_in_date = ? AND r.status IN ('pending','awaiting_payment','confirmed') ORDER BY r.id ASC",
            [$today]
        );
        $departures = Database::fetchAll(
            "SELECT r.*, g.full_name AS guest_name, rc.name AS category_name, pr.room_number
             FROM reservations r JOIN guests g ON g.id = r.guest_id JOIN room_categories rc ON rc.id = r.room_category_id LEFT JOIN physical_rooms pr ON pr.id = r.physical_room_id
             WHERE r.check_out_date = ? AND r.status = 'checked_in' ORDER BY r.id ASC",
            [$today]
        );
        $inHouse = Database::fetchAll(
            "SELECT r.*, g.full_name AS guest_name, g.phone AS guest_phone, rc.name AS category_name, pr.room_number
             FROM reservations r JOIN guests g ON g.id = r.guest_id JOIN room_categories rc ON rc.id = r.room_category_id LEFT JOIN physical_rooms pr ON pr.id = r.physical_room_id
             WHERE r.status = 'checked_in' ORDER BY pr.room_number ASC"
        );
        $allPhysicalRooms = Database::fetchAll('SELECT * FROM physical_rooms ORDER BY room_number ASC');
        $categories = Database::fetchAll('SELECT * FROM room_categories ORDER BY sort_order ASC');
        $notes = Database::fetchAll('SELECT fn.*, a.full_name AS admin_name FROM frontdesk_notes fn LEFT JOIN admins a ON a.id = fn.created_by ORDER BY fn.created_at DESC LIMIT 12');
        render_admin('frontdesk.php', 'Front Desk Operations', 'frontdesk', compact('arrivals', 'departures', 'inHouse', 'allPhysicalRooms', 'categories', 'notes'));

    case 'reservations':
        ReservationEngine::expireStaleHolds();
        $q = trim((string)($_GET['q'] ?? ''));
        $statusFilter = (string)($_GET['status'] ?? '');
        $sql = 'SELECT r.*, g.full_name AS guest_name, g.phone AS guest_phone, rc.name AS category_name, pr.room_number
                FROM reservations r JOIN guests g ON g.id = r.guest_id JOIN room_categories rc ON rc.id = r.room_category_id LEFT JOIN physical_rooms pr ON pr.id = r.physical_room_id WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (r.booking_ref LIKE ? OR g.full_name LIKE ? OR g.phone LIKE ?)';
            $like = "%{$q}%";
            $params = array_merge($params, [$like, $like, $like]);
        }
        if ($statusFilter !== '') {
            $sql .= ' AND r.status = ?';
            $params[] = $statusFilter;
        }
        $sql .= ' ORDER BY r.created_at DESC LIMIT 150';
        $reservations = Database::fetchAll($sql, $params);
        $categories = Database::fetchAll('SELECT * FROM room_categories ORDER BY sort_order ASC');
        $detail = !empty($_GET['view_id']) ? ReservationEngine::getById((int)$_GET['view_id']) : null;
        $detailHistory = $detail ? Database::fetchAll('SELECT * FROM reservation_history WHERE reservation_id = ? ORDER BY created_at DESC', [$detail['id']]) : [];
        render_admin('reservations.php', 'Reservations Management', 'reservations', compact('reservations', 'categories', 'q', 'statusFilter', 'detail', 'detailHistory'));

    case 'calendar':
        $startDate = valid_date((string)($_GET['start'] ?? '')) ? (string)$_GET['start'] : date('Y-m-d');
        $days = [];
        for ($i = 0; $i < 14; $i++) {
            $days[] = date('Y-m-d', strtotime("{$startDate} +{$i} days"));
        }
        $endDate = end($days);
        $rooms = Database::fetchAll('SELECT pr.*, rc.name AS category_name FROM physical_rooms pr JOIN room_categories rc ON rc.id = pr.category_id ORDER BY pr.room_number ASC');
        $bookings = Database::fetchAll(
            "SELECT r.*, g.full_name AS guest_name FROM reservations r JOIN guests g ON g.id = r.guest_id
             WHERE r.status IN ('pending','awaiting_payment','confirmed','checked_in')
               AND r.check_in_date <= ? AND r.check_out_date > ?",
            [$endDate, $startDate]
        );
        render_admin('calendar.php', 'Booking & Availability Calendar', 'calendar', compact('startDate', 'days', 'rooms', 'bookings'));

    case 'rooms':
        $categories = Database::fetchAll('SELECT * FROM room_categories ORDER BY sort_order ASC, id ASC');
        $allPhotos  = Database::fetchAll('SELECT rp.*, m.filename FROM room_photos rp JOIN media_library m ON m.id = rp.media_id ORDER BY rp.is_primary DESC, rp.sort_order ASC');
        $allUnits   = Database::fetchAll('SELECT * FROM physical_rooms ORDER BY room_number ASC');
        $allMedia   = Database::fetchAll('SELECT * FROM media_library ORDER BY sort_order ASC, id DESC');
        $photosByCat = [];
        foreach ($allPhotos as $p) $photosByCat[(int)$p['category_id']][] = $p;
        $unitsByCat = [];
        foreach ($allUnits as $u) $unitsByCat[(int)$u['category_id']][] = $u;
        render_admin('rooms.php', 'Rooms, Suites & Inventory', 'rooms', compact('categories', 'photosByCat', 'unitsByCat', 'allMedia'));

    case 'rates':
        $categories = Database::fetchAll('SELECT * FROM room_categories ORDER BY sort_order ASC');
        $physicalRooms = Database::fetchAll('SELECT * FROM physical_rooms ORDER BY room_number ASC');
        $rules = Database::fetchAll('SELECT rr.*, rc.name AS category_name FROM rate_rules rr LEFT JOIN room_categories rc ON rc.id = rr.category_id ORDER BY rr.priority ASC, rr.id DESC');
        $blackouts = Database::fetchAll('SELECT bd.*, rc.name AS category_name, pr.room_number FROM blackout_dates bd LEFT JOIN room_categories rc ON rc.id = bd.category_id LEFT JOIN physical_rooms pr ON pr.id = bd.physical_room_id ORDER BY bd.start_date DESC');
        render_admin('rates.php', 'Rates, Discounts & Blackout Policies', 'rates', compact('categories', 'physicalRooms', 'rules', 'blackouts'));

    case 'housekeeping':
        $rooms = Database::fetchAll('SELECT pr.*, rc.name AS category_name FROM physical_rooms pr JOIN room_categories rc ON rc.id = pr.category_id ORDER BY pr.room_number ASC');
        $tasks = Database::fetchAll('SELECT ht.*, pr.room_number FROM housekeeping_tasks ht JOIN physical_rooms pr ON pr.id = ht.physical_room_id ORDER BY ht.created_at DESC LIMIT 80');
        render_admin('housekeeping.php', 'Housekeeping Operations', 'housekeeping', compact('rooms', 'tasks'));

    case 'maintenance':
        $rooms = Database::fetchAll('SELECT pr.*, rc.name AS category_name FROM physical_rooms pr JOIN room_categories rc ON rc.id = pr.category_id ORDER BY pr.room_number ASC');
        $tickets = Database::fetchAll('SELECT mt.*, pr.room_number FROM maintenance_tickets mt JOIN physical_rooms pr ON pr.id = mt.physical_room_id ORDER BY mt.created_at DESC LIMIT 80');
        render_admin('maintenance.php', 'Maintenance & Repairs', 'maintenance', compact('rooms', 'tickets'));

    case 'guests':
        if (!empty($_GET['export_ndpa'])) {
            $gid = (int)$_GET['export_ndpa'];
            $g = Database::fetch('SELECT * FROM guests WHERE id = ?', [$gid]);
            $bks = Database::fetchAll('SELECT booking_ref, check_in_date, check_out_date, total_amount, status FROM reservations WHERE guest_id = ?', [$gid]);
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="ndpa_guest_' . $gid . '.json"');
            echo json_encode(['exported_at' => date('c'), 'guest' => $g, 'reservations' => $bks], JSON_PRETTY_PRINT);
            exit;
        }
        $q = trim((string)($_GET['q'] ?? ''));
        $sql = "SELECT g.*, COUNT(r.id) AS stays_count, COALESCE(SUM(r.amount_paid),0) AS total_spent, COALESCE(SUM(r.balance_due),0) AS total_balance
                FROM guests g LEFT JOIN reservations r ON r.guest_id = g.id AND r.status NOT IN ('cancelled','no_show') WHERE 1=1";
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (g.full_name LIKE ? OR g.phone LIKE ? OR g.email LIKE ?)';
            $like = "%{$q}%";
            $params = [$like, $like, $like];
        }
        $sql .= ' GROUP BY g.id ORDER BY g.created_at DESC LIMIT 150';
        $guests = Database::fetchAll($sql, $params);
        $selectedGuest = !empty($_GET['guest_id']) ? Database::fetch('SELECT * FROM guests WHERE id = ?', [(int)$_GET['guest_id']]) : null;
        $guestBookings = $selectedGuest ? Database::fetchAll(
            'SELECT r.*, rc.name AS category_name, pr.room_number FROM reservations r JOIN room_categories rc ON rc.id = r.room_category_id LEFT JOIN physical_rooms pr ON pr.id = r.physical_room_id WHERE r.guest_id = ? ORDER BY r.created_at DESC',
            [$selectedGuest['id']]
        ) : [];
        render_admin('guests.php', 'Guest Management & CRM', 'guests', compact('guests', 'q', 'selectedGuest', 'guestBookings'));

    case 'payments':
        $payments = Database::fetchAll(
            'SELECT p.*, r.booking_ref, g.full_name AS guest_name
             FROM payments p JOIN reservations r ON r.id = p.reservation_id JOIN guests g ON g.id = r.guest_id
             ORDER BY p.created_at DESC LIMIT 120'
        );
        $openBookings = Database::fetchAll(
            "SELECT r.id, r.booking_ref, r.balance_due, g.full_name AS guest_name FROM reservations r JOIN guests g ON g.id = r.guest_id WHERE r.status NOT IN ('cancelled','no_show') ORDER BY r.created_at DESC LIMIT 100"
        );
        $summary = [
            'verified' => (float)Database::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'verified' AND payment_type != 'refund'", [], 0),
            'pending'  => (float)Database::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'pending_verification'", [], 0),
            'refunded' => (float)Database::fetchColumn("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'refunded' AND payment_type = 'refund'", [], 0),
        ];
        render_admin('payments.php', 'Payments & Verification', 'payments', compact('payments', 'openBookings', 'summary'));

    case 'invoices':
        if (!empty($_GET['print_id'])) {
            $doc = InvoiceService::getById((int)$_GET['print_id']);
            if (!$doc) { http_response_code(404); exit('Invoice not found.'); }
            echo InvoiceService::renderPrintableHtml($doc);
            exit;
        }
        $invoices = Database::fetchAll(
            'SELECT i.*, r.booking_ref, g.full_name AS guest_name FROM invoices i JOIN reservations r ON r.id = i.reservation_id JOIN guests g ON g.id = r.guest_id ORDER BY i.created_at DESC LIMIT 100'
        );
        $allBookings = Database::fetchAll('SELECT r.id, r.booking_ref, g.full_name AS guest_name FROM reservations r JOIN guests g ON g.id = r.guest_id ORDER BY r.created_at DESC LIMIT 80');
        render_admin('invoices.php', 'Invoices & Receipts', 'invoices', compact('invoices', 'allBookings'));

    case 'whatsapp':
        $bookings = Database::fetchAll('SELECT r.id, r.booking_ref, g.full_name AS guest_name, g.phone AS guest_phone FROM reservations r JOIN guests g ON g.id = r.guest_id ORDER BY r.created_at DESC LIMIT 60');
        $templates = Database::fetchAll('SELECT * FROM whatsapp_templates ORDER BY id ASC');
        $logs = Database::fetchAll("SELECT * FROM communications_log WHERE channel IN ('whatsapp_click','whatsapp_api') ORDER BY created_at DESC LIMIT 80");
        render_admin('whatsapp.php', 'WhatsApp Business Hub', 'whatsapp', compact('bookings', 'templates', 'logs'));

    case 'communications':
        $allComms = Database::fetchAll('SELECT * FROM communications_log ORDER BY created_at DESC LIMIT 100');
        render_admin('communications.php', 'Central Communications', 'communications', compact('allComms'));

    case 'media':
        $tagFilter = (string)($_GET['tag'] ?? '');
        $mediaItems = $tagFilter !== ''
            ? Database::fetchAll('SELECT * FROM media_library WHERE section_tag = ? ORDER BY sort_order ASC, id DESC', [$tagFilter])
            : Database::fetchAll('SELECT * FROM media_library ORDER BY sort_order ASC, id DESC');
        render_admin('media.php', 'Central Media Library', 'media', compact('mediaItems', 'tagFilter'));

    case 'homepage':
        $heroSlides = Database::fetchAll('SELECT * FROM hero_slides ORDER BY sort_order ASC, id ASC');
        $sections   = Database::fetchAll('SELECT * FROM homepage_sections ORDER BY sort_order ASC, id ASC');
        $allMedia   = Database::fetchAll('SELECT * FROM media_library ORDER BY sort_order ASC, id DESC');
        render_admin('homepage.php', 'Homepage & Hero Manager', 'homepage', compact('heroSlides', 'sections', 'allMedia'));

    case 'cms':
        $pages    = Database::fetchAll('SELECT * FROM website_pages ORDER BY id ASC');
        $gallery  = Database::fetchAll('SELECT * FROM gallery_items ORDER BY sort_order ASC, id DESC');
        $faqs     = Database::fetchAll('SELECT * FROM faqs ORDER BY sort_order ASC, id ASC');
        $allMedia = Database::fetchAll('SELECT * FROM media_library ORDER BY sort_order ASC, id DESC');
        render_admin('cms.php', 'Pages, Gallery & FAQs', 'cms', compact('pages', 'gallery', 'faqs', 'allMedia'));

    case 'cafe':
        $categories = Database::fetchAll('SELECT * FROM cafe_categories ORDER BY sort_order ASC, id ASC');
        $items      = Database::fetchAll('SELECT ci.*, cc.name AS category_name FROM cafe_items ci JOIN cafe_categories cc ON cc.id = ci.category_id ORDER BY ci.sort_order ASC, ci.id DESC');
        $allMedia   = Database::fetchAll('SELECT * FROM media_library ORDER BY sort_order ASC, id DESC');
        render_admin('cafe_admin.php', 'Café & Lounge Manager', 'cafe', compact('categories', 'items', 'allMedia'));

    case 'amenities':
        $amenities = Database::fetchAll('SELECT * FROM amenities ORDER BY sort_order ASC, id ASC');
        $allMedia  = Database::fetchAll('SELECT * FROM media_library ORDER BY sort_order ASC, id DESC');
        render_admin('amenities_admin.php', 'Hotel Amenities Manager', 'amenities', compact('amenities', 'allMedia'));

    case 'offers':
        $offers   = Database::fetchAll('SELECT * FROM special_offers ORDER BY sort_order ASC, id DESC');
        $allMedia = Database::fetchAll('SELECT * FROM media_library ORDER BY sort_order ASC, id DESC');
        render_admin('offers_admin.php', 'Special Offers & Packages', 'offers', compact('offers', 'allMedia'));

    case 'feedback':
        $items = Database::fetchAll('SELECT * FROM guest_feedback ORDER BY created_at DESC LIMIT 100');
        $avgRating = (float)Database::fetchColumn('SELECT COALESCE(AVG(rating),0) FROM guest_feedback', [], 0);
        $publishedTestimonials = (int)Database::fetchColumn("SELECT COUNT(*) FROM guest_feedback WHERE show_as_testimonial = 1 AND is_verified_stay = 1 AND status = 'published'", [], 0);
        render_admin('feedback.php', 'Guest Feedback & Reputation', 'feedback', compact('items', 'avgRating', 'publishedTestimonials'));

    case 'enquiries':
        $enquiries = Database::fetchAll('SELECT * FROM enquiries ORDER BY created_at DESC LIMIT 100');
        render_admin('enquiries.php', 'Website Contact Enquiries', 'enquiries', compact('enquiries'));

    case 'seo':
        $seoPages = Database::fetchAll('SELECT * FROM seo_metadata ORDER BY id ASC');
        $allMedia = Database::fetchAll('SELECT * FROM media_library ORDER BY sort_order ASC, id DESC');
        render_admin('seo.php', 'SEO & Location Settings', 'seo', compact('seoPages', 'allMedia'));

    case 'analytics':
        $startDate = valid_date((string)($_GET['start'] ?? '')) ? (string)$_GET['start'] : date('Y-m-01');
        $endDate   = valid_date((string)($_GET['end'] ?? '')) ? (string)$_GET['end'] : date('Y-m-d');
        $report    = AnalyticsService::financialReport($startDate, $endDate);
        if (($_GET['export'] ?? '') === 'csv') {
            $rows = [];
            foreach ($report['by_category'] as $r) {
                $rows[] = [$r['name'], $r['bookings'], $r['nights'], $r['booked_revenue'], $r['collected_revenue']];
            }
            $rows[] = [];
            $rows[] = ['Metric', 'Value', '', '', ''];
            $rows[] = ['Occupancy %', $report['occupancy_percent'] . '%', 'ADR', $report['adr'], 'RevPAR: ' . $report['revpar']];
            $rows[] = ['Verified Revenue', $report['verified_revenue'], 'Refunds', $report['refunds_total'], 'Discounts: ' . $report['total_discounts']];
            csv_download("brentford_financial_report_{$startDate}_to_{$endDate}.csv", ['Suite Category', 'Bookings', 'Room-Nights', 'Booked Revenue (NGN)', 'Collected Revenue (NGN)'], $rows);
        }
        render_admin('analytics.php', 'Reports & Visitor Analytics', 'analytics', compact('startDate', 'endDate', 'report'));

    case 'users':
        $admins = Database::fetchAll('SELECT a.*, r.name AS role_name FROM admins a JOIN roles r ON r.id = a.role_id ORDER BY a.id ASC');
        $roles  = Database::fetchAll('SELECT * FROM roles ORDER BY id ASC');
        render_admin('users.php', 'Administrator Accounts & 2FA', 'users', compact('admins', 'roles'));

    case 'logs':
        $activityLogs = Database::fetchAll('SELECT al.*, a.full_name AS admin_name FROM activity_logs al LEFT JOIN admins a ON a.id = al.admin_id ORDER BY al.created_at DESC LIMIT 100');
        $errorLines   = Logger::recentErrors(60);
        render_admin('logs.php', 'Activity & Error Logs', 'logs', compact('activityLogs', 'errorLines'));

    case 'settings':
        render_admin('settings.php', 'System Settings', 'settings');

    case 'backups':
        if (!empty($_GET['download_id'])) {
            $rec = Database::fetch('SELECT * FROM backup_records WHERE id = ?', [(int)$_GET['download_id']]);
            if ($rec) {
                $path = BackupService::backupDir() . '/' . basename((string)$rec['filename']);
                if (is_file($path)) {
                    header('Content-Type: application/sql');
                    header('Content-Disposition: attachment; filename="' . basename((string)$rec['filename']) . '"');
                    readfile($path);
                    exit;
                }
            }
        }
        $backups = Database::fetchAll('SELECT * FROM backup_records ORDER BY created_at DESC LIMIT 50');
        render_admin('backups.php', 'Database Backups & Recovery', 'backups', compact('backups'));

    default:
        redirect('/admin?module=dashboard');
}
