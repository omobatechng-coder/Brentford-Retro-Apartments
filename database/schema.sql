-- ============================================================================
-- BRENTFORD RETRO LUXURY SUITES - Complete Relational MySQL Schema
-- Compatible with MySQL 5.7+, MySQL 8.0+, and MariaDB 10.3+ (cPanel Ready)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. ROLES & ADMINISTRATORS
CREATE TABLE IF NOT EXISTS roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    permissions_json TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    username VARCHAR(60) NOT NULL UNIQUE,
    phone VARCHAR(40) DEFAULT NULL,
    password_hash VARCHAR(255) NOT NULL,
    totp_secret VARCHAR(64) DEFAULT NULL,
    totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME DEFAULT NULL,
    last_login_ip VARCHAR(45) DEFAULT NULL,
    failed_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_admins_role FOREIGN KEY (role_id) REFERENCES roles(id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_password_resets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reset_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. CENTRAL MEDIA LIBRARY
CREATE TABLE IF NOT EXISTS media_library (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(255) NOT NULL,
    webp_filename VARCHAR(255) DEFAULT NULL,
    thumb_filename VARCHAR(255) DEFAULT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(80) NOT NULL,
    file_size INT UNSIGNED NOT NULL DEFAULT 0,
    width INT UNSIGNED NOT NULL DEFAULT 0,
    height INT UNSIGNED NOT NULL DEFAULT 0,
    title VARCHAR(180) DEFAULT NULL,
    alt_text VARCHAR(255) NOT NULL DEFAULT '',
    section_tag VARCHAR(60) NOT NULL DEFAULT 'general',
    focal_x TINYINT UNSIGNED NOT NULL DEFAULT 50,
    focal_y TINYINT UNSIGNED NOT NULL DEFAULT 50,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    uploaded_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_media_section (section_tag, is_visible, sort_order),
    CONSTRAINT fk_media_uploader FOREIGN KEY (uploaded_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. ROOM CATEGORIES, PHYSICAL UNITS & PHOTOS
CREATE TABLE IF NOT EXISTS room_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    short_description VARCHAR(320) NOT NULL,
    full_description TEXT NOT NULL,
    base_rate DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    weekend_rate DECIMAL(12,2) DEFAULT NULL,
    max_occupancy TINYINT UNSIGNED NOT NULL DEFAULT 2,
    base_occupancy TINYINT UNSIGNED NOT NULL DEFAULT 2,
    extra_guest_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    breakfast_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    breakfast_included TINYINT(1) NOT NULL DEFAULT 0,
    deposit_percent DECIMAL(5,2) NOT NULL DEFAULT 50.00,
    min_stay TINYINT UNSIGNED NOT NULL DEFAULT 1,
    max_stay TINYINT UNSIGNED NOT NULL DEFAULT 30,
    late_checkout_fee DECIMAL(10,2) NOT NULL DEFAULT 15000.00,
    bed_configuration VARCHAR(120) NOT NULL DEFAULT '1 King Bed',
    room_size_sqm SMALLINT UNSIGNED NOT NULL DEFAULT 32,
    bathroom_facilities VARCHAR(255) NOT NULL DEFAULT 'En-suite rain shower & luxury toiletries',
    amenities_json TEXT DEFAULT NULL,
    primary_media_id INT UNSIGNED DEFAULT NULL,
    verification_notes VARCHAR(255) DEFAULT NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_room_pub (is_published, sort_order),
    CONSTRAINT fk_room_primary_media FOREIGN KEY (primary_media_id) REFERENCES media_library(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS physical_rooms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    room_number VARCHAR(30) NOT NULL UNIQUE,
    floor_label VARCHAR(40) NOT NULL DEFAULT 'Ground Floor',
    status ENUM('vacant','occupied','dirty','cleaning','awaiting_inspection','clean_ready','maintenance','out_of_service') NOT NULL DEFAULT 'clean_ready',
    is_bookable TINYINT(1) NOT NULL DEFAULT 1,
    notes VARCHAR(255) DEFAULT NULL,
    last_cleaned_at DATETIME DEFAULT NULL,
    last_inspected_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_phys_cat_status (category_id, status, is_bookable),
    CONSTRAINT fk_phys_category FOREIGN KEY (category_id) REFERENCES room_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS room_photos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    media_id INT UNSIGNED NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_room_photo (category_id, media_id),
    INDEX idx_room_photo_sort (category_id, sort_order),
    CONSTRAINT fk_rp_category FOREIGN KEY (category_id) REFERENCES room_categories(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_media FOREIGN KEY (media_id) REFERENCES media_library(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. ADVANCED PRICING RULES & BLACKOUT DATES
CREATE TABLE IF NOT EXISTS rate_rules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED DEFAULT NULL,
    name VARCHAR(140) NOT NULL,
    rule_type ENUM('weekend','holiday','seasonal','promotional','corporate','extended_stay') NOT NULL,
    promo_code VARCHAR(40) DEFAULT NULL,
    adjustment_type ENUM('fixed_rate','percent_discount','fixed_discount','percent_markup') NOT NULL,
    value DECIMAL(12,2) NOT NULL,
    start_date DATE DEFAULT NULL,
    end_date DATE DEFAULT NULL,
    min_nights TINYINT UNSIGNED NOT NULL DEFAULT 1,
    days_of_week VARCHAR(30) DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    priority SMALLINT NOT NULL DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rate_active (is_active, rule_type, start_date, end_date),
    INDEX idx_rate_promo (promo_code),
    CONSTRAINT fk_rate_category FOREIGN KEY (category_id) REFERENCES room_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blackout_dates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED DEFAULT NULL,
    physical_room_id INT UNSIGNED DEFAULT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason VARCHAR(200) NOT NULL,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_blackout_range (start_date, end_date),
    CONSTRAINT fk_bo_cat FOREIGN KEY (category_id) REFERENCES room_categories(id) ON DELETE CASCADE,
    CONSTRAINT fk_bo_phys FOREIGN KEY (physical_room_id) REFERENCES physical_rooms(id) ON DELETE CASCADE,
    CONSTRAINT fk_bo_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. GUESTS (CRM + NDPA 2023 Compliance)
CREATE TABLE IF NOT EXISTS guests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(160) DEFAULT NULL,
    phone VARCHAR(40) NOT NULL,
    whatsapp_number VARCHAR(40) DEFAULT NULL,
    nationality VARCHAR(80) DEFAULT 'Nigerian',
    id_type VARCHAR(60) DEFAULT NULL,
    id_number VARCHAR(80) DEFAULT NULL,
    preferences TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    vip_flag TINYINT(1) NOT NULL DEFAULT 0,
    privacy_consent TINYINT(1) NOT NULL DEFAULT 1,
    consent_timestamp DATETIME DEFAULT NULL,
    anonymized_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_guest_phone (phone),
    INDEX idx_guest_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. RESERVATIONS & HISTORY
CREATE TABLE IF NOT EXISTS reservations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_ref VARCHAR(32) NOT NULL UNIQUE,
    guest_id INT UNSIGNED NOT NULL,
    room_category_id INT UNSIGNED NOT NULL,
    physical_room_id INT UNSIGNED DEFAULT NULL,
    source ENUM('website','walk_in','whatsapp','phone','corporate') NOT NULL DEFAULT 'website',
    check_in_date DATE NOT NULL,
    check_out_date DATE NOT NULL,
    nights SMALLINT UNSIGNED NOT NULL,
    adults TINYINT UNSIGNED NOT NULL DEFAULT 1,
    children TINYINT UNSIGNED NOT NULL DEFAULT 0,
    extra_guests TINYINT UNSIGNED NOT NULL DEFAULT 0,
    include_breakfast TINYINT(1) NOT NULL DEFAULT 0,
    late_checkout TINYINT(1) NOT NULL DEFAULT 0,
    promo_code VARCHAR(40) DEFAULT NULL,
    nightly_rate DECIMAL(12,2) NOT NULL,
    rate_breakdown_json TEXT DEFAULT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    extra_charges DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL,
    deposit_required DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance_due DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','awaiting_payment','confirmed','checked_in','checked_out','cancelled','no_show') NOT NULL DEFAULT 'pending',
    payment_status ENUM('unpaid','deposit_paid','partially_paid','fully_paid','refunded') NOT NULL DEFAULT 'unpaid',
    hold_expires_at DATETIME DEFAULT NULL,
    special_requests TEXT DEFAULT NULL,
    internal_notes TEXT DEFAULT NULL,
    checked_in_at DATETIME DEFAULT NULL,
    checked_out_at DATETIME DEFAULT NULL,
    cancelled_at DATETIME DEFAULT NULL,
    cancellation_reason VARCHAR(255) DEFAULT NULL,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_res_dates (check_in_date, check_out_date, status),
    INDEX idx_res_phys_dates (physical_room_id, status, check_in_date, check_out_date),
    INDEX idx_res_status (status, payment_status),
    INDEX idx_res_hold (hold_expires_at),
    CONSTRAINT fk_res_guest FOREIGN KEY (guest_id) REFERENCES guests(id) ON UPDATE CASCADE,
    CONSTRAINT fk_res_cat FOREIGN KEY (room_category_id) REFERENCES room_categories(id) ON UPDATE CASCADE,
    CONSTRAINT fk_res_phys FOREIGN KEY (physical_room_id) REFERENCES physical_rooms(id) ON DELETE SET NULL,
    CONSTRAINT fk_res_creator FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservation_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED NOT NULL,
    action VARCHAR(80) NOT NULL,
    old_status VARCHAR(40) DEFAULT NULL,
    new_status VARCHAR(40) DEFAULT NULL,
    old_room_id INT UNSIGNED DEFAULT NULL,
    new_room_id INT UNSIGNED DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    admin_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rh_res (reservation_id),
    CONSTRAINT fk_rh_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_rh_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. PAYMENTS & INVOICES / RECEIPTS
CREATE TABLE IF NOT EXISTS payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED NOT NULL,
    payment_ref VARCHAR(64) NOT NULL UNIQUE,
    idempotency_key VARCHAR(120) NOT NULL UNIQUE,
    gateway ENUM('bank_transfer','cash','pos','paystack','flutterwave','manual_refund') NOT NULL DEFAULT 'bank_transfer',
    payment_type ENUM('deposit','part_payment','full_payment','balance','refund') NOT NULL DEFAULT 'deposit',
    amount DECIMAL(12,2) NOT NULL,
    currency CHAR(3) NOT NULL DEFAULT 'NGN',
    status ENUM('pending_verification','verified','failed','refunded') NOT NULL DEFAULT 'pending_verification',
    gateway_reference VARCHAR(120) DEFAULT NULL,
    gateway_payload TEXT DEFAULT NULL,
    proof_note VARCHAR(255) DEFAULT NULL,
    verified_by INT UNSIGNED DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    paid_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_pay_res (reservation_id, status),
    INDEX idx_pay_gw_ref (gateway_reference),
    CONSTRAINT fk_pay_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_verifier FOREIGN KEY (verified_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invoices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number VARCHAR(40) NOT NULL UNIQUE,
    reservation_id INT UNSIGNED NOT NULL,
    document_type ENUM('invoice','receipt') NOT NULL DEFAULT 'invoice',
    payment_id INT UNSIGNED DEFAULT NULL,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    discounts DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    extras DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    tax DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    balance_due DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    issued_by INT UNSIGNED DEFAULT NULL,
    issued_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_inv_res (reservation_id),
    CONSTRAINT fk_inv_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    CONSTRAINT fk_inv_pay FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL,
    CONSTRAINT fk_inv_admin FOREIGN KEY (issued_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. HOUSEKEEPING, MAINTENANCE & FRONT DESK NOTES
CREATE TABLE IF NOT EXISTS housekeeping_tasks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    physical_room_id INT UNSIGNED NOT NULL,
    task_type ENUM('checkout_clean','stayover_clean','deep_clean','inspection','turndown') NOT NULL DEFAULT 'checkout_clean',
    status ENUM('pending','in_progress','awaiting_inspection','completed') NOT NULL DEFAULT 'pending',
    priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
    assigned_to VARCHAR(120) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    started_at DATETIME DEFAULT NULL,
    completed_at DATETIME DEFAULT NULL,
    inspected_by INT UNSIGNED DEFAULT NULL,
    inspected_at DATETIME DEFAULT NULL,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_hk_status (status, physical_room_id),
    CONSTRAINT fk_hk_room FOREIGN KEY (physical_room_id) REFERENCES physical_rooms(id) ON DELETE CASCADE,
    CONSTRAINT fk_hk_inspector FOREIGN KEY (inspected_by) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT fk_hk_creator FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS maintenance_tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    physical_room_id INT UNSIGNED NOT NULL,
    title VARCHAR(160) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
    status ENUM('reported','assigned','in_progress','awaiting_inspection','resolved') NOT NULL DEFAULT 'reported',
    photo_media_id INT UNSIGNED DEFAULT NULL,
    assigned_to VARCHAR(120) DEFAULT NULL,
    blocks_booking TINYINT(1) NOT NULL DEFAULT 1,
    resolution_notes TEXT DEFAULT NULL,
    reported_by INT UNSIGNED DEFAULT NULL,
    resolved_at DATETIME DEFAULT NULL,
    inspected_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_mt_status (status, physical_room_id),
    CONSTRAINT fk_mt_room FOREIGN KEY (physical_room_id) REFERENCES physical_rooms(id) ON DELETE CASCADE,
    CONSTRAINT fk_mt_photo FOREIGN KEY (photo_media_id) REFERENCES media_library(id) ON DELETE SET NULL,
    CONSTRAINT fk_mt_reporter FOREIGN KEY (reported_by) REFERENCES admins(id) ON DELETE SET NULL,
    CONSTRAINT fk_mt_inspector FOREIGN KEY (inspected_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS frontdesk_notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    note_date DATE NOT NULL,
    shift ENUM('morning','afternoon','night','all_day') NOT NULL DEFAULT 'all_day',
    category ENUM('handover','vip','maintenance','general') NOT NULL DEFAULT 'general',
    content TEXT NOT NULL,
    is_pinned TINYINT(1) NOT NULL DEFAULT 0,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fd_date (note_date, is_pinned),
    CONSTRAINT fk_fd_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. WEBSITE CMS (HERO, PAGES, AMENITIES, CAFE, GALLERY, OFFERS, FAQS)
CREATE TABLE IF NOT EXISTS hero_slides (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    eyebrow VARCHAR(140) DEFAULT NULL,
    headline VARCHAR(220) NOT NULL,
    subheadline TEXT DEFAULT NULL,
    cta_primary_text VARCHAR(80) DEFAULT 'Reserve Your Suite',
    cta_primary_url VARCHAR(200) DEFAULT '/reservations',
    cta_secondary_text VARCHAR(80) DEFAULT 'Explore Suites',
    cta_secondary_url VARCHAR(200) DEFAULT '/rooms',
    media_id INT UNSIGNED DEFAULT NULL,
    video_url VARCHAR(255) DEFAULT NULL,
    overlay_opacity DECIMAL(3,2) NOT NULL DEFAULT 0.48,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_hero_media FOREIGN KEY (media_id) REFERENCES media_library(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS homepage_sections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_key VARCHAR(60) NOT NULL UNIQUE,
    section_type ENUM('builtin','custom') NOT NULL DEFAULT 'builtin',
    eyebrow VARCHAR(120) DEFAULT NULL,
    heading VARCHAR(200) NOT NULL,
    subheading TEXT DEFAULT NULL,
    body_html MEDIUMTEXT DEFAULT NULL,
    media_id INT UNSIGNED DEFAULT NULL,
    cta_text VARCHAR(80) DEFAULT NULL,
    cta_url VARCHAR(200) DEFAULT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_hs_media FOREIGN KEY (media_id) REFERENCES media_library(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS website_pages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(80) NOT NULL UNIQUE,
    title VARCHAR(180) NOT NULL,
    subtitle VARCHAR(280) DEFAULT NULL,
    hero_media_id INT UNSIGNED DEFAULT NULL,
    body_html MEDIUMTEXT NOT NULL,
    extra_json TEXT DEFAULT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    updated_by INT UNSIGNED DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_page_media FOREIGN KEY (hero_media_id) REFERENCES media_library(id) ON DELETE SET NULL,
    CONSTRAINT fk_page_admin FOREIGN KEY (updated_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS amenities (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    icon_key VARCHAR(40) NOT NULL DEFAULT 'star',
    short_description VARCHAR(240) NOT NULL,
    full_description TEXT DEFAULT NULL,
    media_id INT UNSIGNED DEFAULT NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 1,
    is_verified TINYINT(1) NOT NULL DEFAULT 1,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_amen_media FOREIGN KEY (media_id) REFERENCES media_library(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cafe_categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(240) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cafe_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(140) NOT NULL,
    description VARCHAR(300) DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    media_id INT UNSIGNED DEFAULT NULL,
    is_daily_special TINYINT(1) NOT NULL DEFAULT 0,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_cafe_cat FOREIGN KEY (category_id) REFERENCES cafe_categories(id) ON DELETE CASCADE,
    CONSTRAINT fk_cafe_media FOREIGN KEY (media_id) REFERENCES media_library(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS gallery_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    media_id INT UNSIGNED NOT NULL,
    category ENUM('suites','lobby_reception','cafe_lounge','bathrooms','experience') NOT NULL DEFAULT 'suites',
    caption VARCHAR(240) DEFAULT NULL,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    is_visible TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gal_media FOREIGN KEY (media_id) REFERENCES media_library(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS special_offers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(120) NOT NULL UNIQUE,
    title VARCHAR(160) NOT NULL,
    badge VARCHAR(60) DEFAULT 'Limited Offer',
    summary VARCHAR(300) NOT NULL,
    details TEXT NOT NULL,
    discount_label VARCHAR(80) DEFAULT NULL,
    promo_code VARCHAR(40) DEFAULT NULL,
    media_id INT UNSIGNED DEFAULT NULL,
    valid_from DATE DEFAULT NULL,
    valid_until DATE DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_offer_media FOREIGN KEY (media_id) REFERENCES media_library(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faqs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    question VARCHAR(260) NOT NULL,
    answer TEXT NOT NULL,
    category VARCHAR(60) NOT NULL DEFAULT 'Reservations',
    is_published TINYINT(1) NOT NULL DEFAULT 1,
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. GUEST FEEDBACK, TESTIMONIALS & ENQUIRIES
CREATE TABLE IF NOT EXISTS guest_feedback (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED DEFAULT NULL,
    guest_id INT UNSIGNED DEFAULT NULL,
    guest_name VARCHAR(140) NOT NULL,
    guest_email VARCHAR(160) DEFAULT NULL,
    guest_phone VARCHAR(40) DEFAULT NULL,
    feedback_type ENUM('review','testimonial','complaint','suggestion') NOT NULL DEFAULT 'review',
    rating TINYINT UNSIGNED DEFAULT 5,
    subject VARCHAR(180) DEFAULT NULL,
    message TEXT NOT NULL,
    status ENUM('new','in_review','resolved','published','rejected') NOT NULL DEFAULT 'new',
    is_verified_stay TINYINT(1) NOT NULL DEFAULT 0,
    show_as_testimonial TINYINT(1) NOT NULL DEFAULT 0,
    assigned_to VARCHAR(120) DEFAULT NULL,
    management_response TEXT DEFAULT NULL,
    resolved_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_fb_status (status, show_as_testimonial),
    CONSTRAINT fk_fb_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL,
    CONSTRAINT fk_fb_guest FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS enquiries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(140) NOT NULL,
    email VARCHAR(160) DEFAULT NULL,
    phone VARCHAR(40) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    source_page VARCHAR(120) DEFAULT '/contact',
    status ENUM('new','replied','archived') NOT NULL DEFAULT 'new',
    assigned_to INT UNSIGNED DEFAULT NULL,
    admin_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_enq_admin FOREIGN KEY (assigned_to) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. WHATSAPP TEMPLATES & CENTRAL COMMUNICATIONS LOG
CREATE TABLE IF NOT EXISTS whatsapp_templates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    template_key VARCHAR(60) NOT NULL UNIQUE,
    title VARCHAR(140) NOT NULL,
    meta_template_name VARCHAR(100) DEFAULT NULL,
    language_code VARCHAR(15) NOT NULL DEFAULT 'en',
    body_template TEXT NOT NULL,
    is_approved TINYINT(1) NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS communications_log (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT UNSIGNED DEFAULT NULL,
    guest_id INT UNSIGNED DEFAULT NULL,
    channel ENUM('whatsapp_click','whatsapp_api','email','sms') NOT NULL,
    direction ENUM('outbound','inbound') NOT NULL DEFAULT 'outbound',
    recipient VARCHAR(180) NOT NULL,
    template_key VARCHAR(60) DEFAULT NULL,
    subject VARCHAR(200) DEFAULT NULL,
    message_body TEXT NOT NULL,
    status ENUM('queued','prepared','sent','delivered','read','failed') NOT NULL DEFAULT 'prepared',
    provider_message_id VARCHAR(140) DEFAULT NULL,
    provider_response TEXT DEFAULT NULL,
    retry_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_by INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_comm_res (reservation_id, channel),
    INDEX idx_comm_status (status, channel),
    CONSTRAINT fk_comm_res FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL,
    CONSTRAINT fk_comm_guest FOREIGN KEY (guest_id) REFERENCES guests(id) ON DELETE SET NULL,
    CONSTRAINT fk_comm_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. SEO, SETTINGS, AUDIT LOGS, ANALYTICS & BACKUPS
CREATE TABLE IF NOT EXISTS seo_metadata (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    page_key VARCHAR(80) NOT NULL UNIQUE,
    meta_title VARCHAR(180) NOT NULL,
    meta_description VARCHAR(320) NOT NULL,
    canonical_path VARCHAR(160) NOT NULL,
    og_title VARCHAR(180) DEFAULT NULL,
    og_description VARCHAR(320) DEFAULT NULL,
    og_media_id INT UNSIGNED DEFAULT NULL,
    robots_directive VARCHAR(60) NOT NULL DEFAULT 'index, follow',
    schema_type VARCHAR(60) NOT NULL DEFAULT 'Hotel',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_seo_media FOREIGN KEY (og_media_id) REFERENCES media_library(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_group VARCHAR(50) NOT NULL DEFAULT 'general',
    setting_value TEXT DEFAULT NULL,
    is_secret TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_settings_group (setting_group)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(60) DEFAULT NULL,
    entity_id VARCHAR(60) DEFAULT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_act_admin (admin_id, created_at),
    INDEX idx_act_entity (entity_type, entity_id),
    CONSTRAINT fk_act_admin FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS visitor_analytics (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    visit_date DATE NOT NULL,
    page_path VARCHAR(200) NOT NULL,
    referrer_host VARCHAR(160) DEFAULT NULL,
    device_type ENUM('desktop','tablet','mobile') NOT NULL DEFAULT 'desktop',
    session_hash CHAR(64) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_va_date (visit_date, page_path),
    INDEX idx_va_session (visit_date, session_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backup_records (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(200) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
    backup_type ENUM('manual','scheduled','pre_restore') NOT NULL DEFAULT 'manual',
    status ENUM('completed','failed','restored') NOT NULL DEFAULT 'completed',
    created_by INT UNSIGNED DEFAULT NULL,
    notes VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bkp_admin FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
