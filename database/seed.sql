-- ============================================================================
-- BRENTFORD RETRO APARTMENTS: Primary Content Seed (Migrated from preview NEW.html)
-- Strictly preserves actual business identity, room categories, pricing,
-- amenities, contact information, and brand messaging.
-- Zero em dashes, zero invented offers, zero fake reviews/testimonials,
-- zero fake bookings/revenue, and zero hardcoded administrator passwords.
-- ============================================================================

SET NAMES utf8mb4;

-- 1. ROLES (RBAC)
INSERT INTO roles (id, slug, name, description, permissions_json) VALUES
(1, 'super_admin', 'General Manager (Super Admin)', 'Full administrative access across all hotel operations, pricing, finance, content, backups, and access control.', '["*"]'),
(2, 'front_desk', 'Front Desk & Operations Manager', 'Manages reservations, front desk arrivals/departures, physical rooms, housekeeping, maintenance, guests, WhatsApp, and enquiries.', '["dashboard.view","frontdesk.manage","reservations.manage","calendar.view","rooms.view","housekeeping.manage","maintenance.manage","guests.manage","whatsapp.manage","communications.manage","enquiries.manage","feedback.manage","cafe.manage"]'),
(3, 'finance_cms', 'Finance & Content Manager', 'Manages payments, invoices, receipts, financial reports, rates, media library, CMS, gallery, offers, and SEO.', '["dashboard.view","reservations.view","payments.manage","invoices.manage","rates.manage","analytics.view","media.manage","homepage.manage","cms.manage","offers.manage","amenities.manage","seo.manage","cafe.manage","guests.view"]')
ON DUPLICATE KEY UPDATE name = VALUES(name), permissions_json = VALUES(permissions_json);

-- 2. CENTRAL MEDIA LIBRARY (Managed photography: all replaceable/reorderable in Admin)
INSERT INTO media_library (id, filename, webp_filename, thumb_filename, original_name, mime_type, file_size, width, height, title, alt_text, section_tag, focal_x, focal_y, is_visible, sort_order) VALUES
(1, 'hero-lobby.jpg', 'hero-lobby.webp', 'thumb_hero-lobby.jpg', 'hero-lobby.jpg', 'image/jpeg', 194500, 1600, 900, 'Archived Placeholder Lobby', 'Archived placeholder image', 'archived', 50, 50, 0, 99),
(2, 'hero-suite.jpg', 'hero-suite.webp', 'thumb_hero-suite.jpg', 'hero-suite.jpg', 'image/jpeg', 185000, 1600, 900, 'Archived Placeholder Suite', 'Archived placeholder image', 'archived', 50, 50, 0, 99),
(3, 'room-studio.jpg', 'room-studio.webp', 'thumb_room-studio.jpg', 'room-studio.jpg', 'image/jpeg', 69530, 1024, 571, 'Studio Room Bedroom', 'Studio Room at Brentford Retro Apartments featuring queen bed, warm wood headboard, bedside reading lamps and en-suite bathroom', 'rooms', 50, 50, 1, 1),
(4, 'room-executive.jpg', 'room-executive.webp', 'thumb_room-executive.jpg', 'room-executive.jpg', 'image/jpeg', 58698, 1024, 571, 'Executive Suite Bedroom', 'Executive Suite bedroom at Brentford Retro Apartments featuring king bed, crisp white linens, warm wood headboard and golden drapes', 'rooms', 50, 50, 1, 4),
(5, 'room-vip.jpg', 'room-vip.webp', 'thumb_room-vip.jpg', 'room-vip.jpg', 'image/jpeg', 59469, 1024, 571, 'VIP Suite Bedroom', 'VIP Suite bedroom at Brentford Retro Apartments featuring king bed, plush white linens, upholstered headboard and warm wood accents', 'rooms', 50, 50, 1, 5),
(6, 'room-presidential.jpg', 'room-presidential.webp', 'thumb_room-presidential.jpg', 'room-presidential.jpg', 'image/jpeg', 245000, 1400, 1050, 'Presidential Suite', 'Presidential Suite at Brentford Retro Apartments with sprawling lounge and classic elegance', 'rooms_pending', 50, 50, 1, 22),
(7, 'cafe-lounge.jpg', 'cafe-lounge.webp', 'thumb_cafe-lounge.jpg', 'cafe-lounge.jpg', 'image/jpeg', 95390, 1024, 571, 'Brentford In-House Cafe Interior', 'In-house cafe interior with warm wood paneling, display shelving, and brass dining tables at Brentford Retro Apartments', 'cafe', 50, 50, 1, 2),
(8, 'reception-desk.jpg', 'reception-desk.webp', 'thumb_reception-desk.jpg', 'reception-desk.jpg', 'image/jpeg', 74458, 778, 584, 'Front Desk & Reception', 'Modern reception desk with warm wood slat feature wall, ambient circular lighting, and marble floors at Brentford Retro Apartments, Kaduna', 'reception', 50, 50, 1, 3),
(9, 'luxury-bath.jpg', 'luxury-bath.webp', 'thumb_luxury-bath.jpg', 'luxury-bath.jpg', 'image/jpeg', 171000, 1400, 1050, 'Archived Placeholder Bath', 'Archived placeholder image', 'archived', 50, 50, 0, 99),
(10, 'brentford-crest.jpg', 'brentford-crest.webp', 'thumb_brentford-crest.jpg', 'brentford-official-logo.jpg', 'image/jpeg', 13015, 442, 331, 'Brentford Official Logo', 'Brentford Retro Apartments official gold brand logo', 'brand', 50, 50, 1, 10),
(11, 'cafe-seating.jpg', 'cafe-seating.webp', 'thumb_cafe-seating.jpg', 'cafe-seating.jpg', 'image/jpeg', 93776, 1024, 571, 'Brentford Cafe Dining Tables', 'Warm leather armchairs and brass-base dining tables inside Brentford Cafe, Ungwan Rimi, Kaduna', 'cafe', 50, 50, 1, 7),
(12, 'cafe-banquette.jpg', 'cafe-banquette.webp', 'thumb_cafe-banquette.jpg', 'cafe-banquette.jpg', 'image/jpeg', 84528, 1024, 571, 'Brentford Cafe Lounge Booths', 'Comfortable leather banquette seating inside Brentford Retro Apartments Cafe and Lounge', 'cafe', 50, 50, 1, 8),
(13, 'room-studio-lounge.jpg', 'room-studio-lounge.webp', 'thumb_room-studio-lounge.jpg', 'room-studio-lounge.jpg', 'image/jpeg', 61552, 1024, 571, 'Studio Room Sitting Area & Smart TV', 'Studio Room lounge corner with plush beige armchairs, nested wooden tables and wall-mounted Smart TV at Brentford Retro Apartments', 'rooms', 50, 50, 1, 6),
(14, 'room-studio-seating.jpg', 'room-studio-seating.webp', 'thumb_room-studio-seating.jpg', 'room-studio-seating.jpg', 'image/jpeg', 63011, 1024, 571, 'Studio Room Lounge & Sofa Seating', 'Studio Room spacious seating area with twin velvet armchairs, sofa and Smart TV at Brentford Retro Apartments', 'rooms', 50, 50, 1, 9),
(15, 'room-studio-kitchenette.jpg', 'room-studio-kitchenette.webp', 'thumb_room-studio-kitchenette.jpg', 'room-studio-kitchenette.jpg', 'image/jpeg', 46083, 1024, 571, 'Studio Room Private Kitchenette', 'Studio Room private kitchenette with marble countertop, sink, microwave and electric kettle at Brentford Retro Apartments', 'rooms', 50, 50, 1, 10),
(16, 'room-executive-lounge.jpg', 'room-executive-lounge.webp', 'thumb_room-executive-lounge.jpg', 'room-executive-lounge.jpg', 'image/jpeg', 74330, 1024, 571, 'Executive Suite Chesterfield Lounge', 'Executive Suite private living room with tufted cream Chesterfield sofas, wooden coffee table and Smart TV at Brentford Retro Apartments', 'rooms', 50, 50, 1, 11),
(17, 'room-executive-sitting.jpg', 'room-executive-sitting.webp', 'thumb_room-executive-sitting.jpg', 'room-executive-sitting.jpg', 'image/jpeg', 67230, 1024, 584, 'Executive Suite Sitting Area & Refreshments', 'Executive Suite sitting room with reclining lounge chair, sofa, Moroccan leather pouf, mini fridge, microwave and kettle', 'rooms', 50, 50, 1, 12),
(18, 'room-executive-tv.jpg', 'room-executive-tv.webp', 'thumb_room-executive-tv.jpg', 'room-executive-tv.jpg', 'image/jpeg', 66380, 1024, 584, 'Executive Suite Entertainment Lounge', 'Executive Suite lounge showing wall-mounted Smart TV, walnut media console, mini fridge and microwave at Brentford Retro Apartments', 'rooms', 50, 50, 1, 13),
(19, 'room-vip-lounge.jpg', 'room-vip-lounge.webp', 'thumb_room-vip-lounge.jpg', 'room-vip-lounge.jpg', 'image/jpeg', 58554, 1024, 571, 'VIP Suite Private Living Room', 'VIP Suite private lounge with cream sectional sofa, carved wood glass-top coffee table and classic artwork at Brentford Retro Apartments', 'rooms', 50, 50, 1, 14),
(20, 'room-vip-living.jpg', 'room-vip-living.webp', 'thumb_room-vip-living.jpg', 'room-vip-living.jpg', 'image/jpeg', 60087, 859, 571, 'VIP Suite Lounge & Ambient Lighting', 'VIP Suite living space with recessed LED tray ceiling lighting, golden drapes, L-shaped sofa and Smart TV', 'rooms', 50, 50, 1, 15),
(21, 'room-vip-kitchenette.jpg', 'room-vip-kitchenette.webp', 'thumb_room-vip-kitchenette.jpg', 'room-vip-kitchenette.jpg', 'image/jpeg', 73959, 1024, 571, 'VIP Suite Kitchenette & TV Lounge', 'VIP Suite kitchenette with marble countertop, sink, microwave, electric kettle, Smart TV and floor-to-ceiling drapes', 'rooms', 50, 50, 1, 16),
(22, 'room-vip-bedroom-tv.jpg', 'room-vip-bedroom-tv.webp', 'thumb_room-vip-bedroom-tv.jpg', 'room-vip-bedroom-tv.jpg', 'image/jpeg', 54017, 860, 571, 'VIP Suite Bedroom & Lounge Entrance', 'VIP Suite bedroom featuring wall-mounted Smart TV and private doorway opening into the living room', 'rooms', 50, 50, 1, 17)
ON DUPLICATE KEY UPDATE title = VALUES(title), alt_text = VALUES(alt_text), section_tag = VALUES(section_tag), is_visible = VALUES(is_visible), width = VALUES(width), height = VALUES(height), file_size = VALUES(file_size), sort_order = VALUES(sort_order);

-- 3. SITE SETTINGS (Migrated directly from preview NEW.html; 100% Admin Editable)
INSERT INTO site_settings (setting_key, setting_group, setting_value, is_secret) VALUES
('hotel_name', 'general', 'Brentford Retro Apartments', 0),
('hotel_short_name', 'general', 'Brentford Retro', 0),
('hotel_subline', 'general', 'Retro Apartments | Kaduna', 0),
('hotel_tagline', 'general', 'Vintage Elegance, Modern Comfort', 0),
('official_address', 'contact', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria', 0),
('city', 'contact', 'Kaduna', 0),
('state', 'contact', 'Kaduna State', 0),
('country', 'contact', 'Nigeria', 0),
('whatsapp_number', 'contact', '+2348121016655', 0),
('whatsapp_display', 'contact', '0812 101 6655', 0),
('phone_number', 'contact', '+2349055550267', 0),
('phone_display', 'contact', '0905 555 0267', 0),
('email_reservations', 'contact', '', 0),
('email_general', 'contact', '', 0),
('checkin_time', 'operations', '1:00 PM', 0),
('checkout_time', 'operations', '12:00 PM', 0),
('currency_code', 'operations', 'NGN', 0),
('currency_symbol', 'operations', '₦', 0),
('tax_rate_percent', 'operations', '0', 0),
('hold_duration_minutes', 'operations', '30', 0),
('default_booking_approval', 'operations', 'admin_approval', 0),
('logo_media_id', 'brand', '10', 0),
('about_media_id', 'brand', '8', 0),
('about_secondary_media_id', 'brand', '3', 0),
('cafe_hero_media_id', 'cafe', '7', 0),
('cafe_hours', 'cafe', 'Daily Service (Continental Breakfast, Coffee & Light Meals)', 0),
('cafe_intro', 'cafe', 'In-house cafe serving continental breakfast, coffee and light meals daily.', 0),
('map_lat', 'location', '10.5264', 0),
('map_lng', 'location', '7.4560', 0),
('map_embed_query', 'location', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria', 0),
('google_review_url', 'reputation', '', 0),
('bank_name', 'payments', '', 0),
('bank_account_name', 'payments', 'Brentford Retro Apartments', 0),
('bank_account_number', 'payments', '', 0),
('paystack_enabled', 'payments', '0', 0),
('paystack_public_key', 'payments', '', 0),
('paystack_secret_key', 'payments', '', 1),
('flutterwave_enabled', 'payments', '0', 0),
('flutterwave_public_key', 'payments', '', 0),
('flutterwave_secret_key', 'payments', '', 1),
('flutterwave_webhook_hash', 'payments', '', 1),
('whatsapp_api_enabled', 'whatsapp', '0', 0),
('whatsapp_phone_number_id', 'whatsapp', '', 0),
('whatsapp_business_account_id', 'whatsapp', '', 0),
('whatsapp_access_token', 'whatsapp', '', 1),
('whatsapp_webhook_verify_token', 'whatsapp', 'brentford_wa_verify_2026', 1),
('smtp_enabled', 'email', '0', 0),
('smtp_host', 'email', '', 0),
('smtp_port', 'email', '587', 0),
('smtp_username', 'email', '', 0),
('smtp_password', 'email', '', 1),
('smtp_encryption', 'email', 'tls', 0),
('smtp_from_email', 'email', '', 0),
('smtp_from_name', 'email', 'Brentford Retro Apartments', 0),
('sms_enabled', 'sms', '0', 0),
('sms_provider', 'sms', 'termii', 0),
('sms_api_key', 'sms', '', 1),
('sms_sender_id', 'sms', 'Brentford', 0),
('ga_measurement_id', 'seo', '', 0),
('gsc_verification_code', 'seo', '', 0),
('social_instagram', 'social', '', 0),
('social_facebook', 'social', '', 0),
('social_twitter', 'social', '', 0),
('footer_about', 'cms', 'Classic design and vintage elegance combined with executive modern amenities in the heart of Kaduna.', 0),
('homepage_story_eyebrow', 'cms', 'Our Story', 0),
('homepage_story_heading', 'cms', 'A Retro Soul, A Modern Heart', 0),
('homepage_story_body', 'cms', 'Tucked away at House 1, Queen Amina Road in the serene neighbourhood of Ungwan Rimi, Brentford Retro Apartments was conceived for the discerning traveller who appreciates the grace of a bygone era without surrendering a single modern comfort.\n\nEvery corner of the hotel echoes classic design: rich tones, ornate detailing and vintage elegance. Yet behind the timeless facade you will find executive-grade amenities, high-speed internet, plush bedding, smart conveniences and impeccable service.', 0),
('homepage_story_signature', 'cms', 'The Brentford Experience', 0),
('homepage_about_quote', 'cms', 'Old-world warmth, new-world comfort. Brentford is not just a place to stay. It is a place to remember.', 0),
('homepage_quote', 'cms', 'Step into a world where every detail whispers elegance and every comfort answers modern life.', 0),
('ndpa_retention_months', 'privacy', '36', 0),
('session_timeout_minutes', 'security', '60', 0)
ON DUPLICATE KEY UPDATE setting_group = VALUES(setting_group);

-- 4. HERO SLIDES (100% Real Uploaded Brentford Photography; auto-expands with every newly uploaded photo)
INSERT INTO hero_slides (id, eyebrow, headline, subheadline, cta_primary_text, cta_primary_url, cta_secondary_text, cta_secondary_url, media_id, overlay_opacity, is_active, sort_order) VALUES
(1, 'Est. Kaduna | Vintage Elegance, Modern Comfort', 'Where Classic Charm Meets Executive Luxury', 'Brentford Retro Apartments blends timeless design and vintage elegance with the finest modern amenities. Your distinguished home in the heart of Ungwan Rimi, Kaduna.', 'Explore Our Suites', '#suites', 'Book Your Stay', '#book', 3, 0.45, 1, 1),
(2, 'House 1, Queen Amina Road, Ungwan Rimi', 'Old-World Warmth, New-World Comfort', 'Enjoy continental breakfast, freshly brewed coffee, and light meals inside our serene in-house Cafe and Lounge in Ungwan Rimi, Kaduna.', 'Explore Cafe & Lounge', '/cafe', 'Book Your Stay', '#book', 7, 0.42, 1, 2),
(3, 'Executive Comfort in Kaduna', 'A Retro Soul, A Modern Heart', 'Thoughtfully furnished one-bedroom suites with private lounges, Smart TV, high-speed Wi-Fi, full air conditioning, and uninterrupted power backup.', 'Explore Our Suites', '#suites', 'View Photo Gallery', '/gallery', 19, 0.44, 1, 3),
(4, '24/7 Reception & Concierge', 'Your Distinguished Home in Kaduna', 'Arrive anytime to warm, attentive hospitality, fenced on-site parking, and instant WhatsApp reservation support.', 'Book Your Stay', '#book', 'Our Story', '/about', 8, 0.44, 1, 4)
ON DUPLICATE KEY UPDATE headline = VALUES(headline), eyebrow = VALUES(eyebrow), subheadline = VALUES(subheadline), cta_primary_url = VALUES(cta_primary_url), cta_secondary_url = VALUES(cta_secondary_url), media_id = VALUES(media_id);

-- 5. HOMEPAGE SECTIONS (Allows Admin to reorder, edit headings, hide/publish, or add custom sections)
INSERT IGNORE INTO homepage_sections (id, section_key, section_type, eyebrow, heading, subheading, cta_text, cta_url, is_published, sort_order) VALUES
(1, 'about', 'builtin', 'Our Story', 'A Retro Soul, A Modern Heart', 'Old-world warmth, new-world comfort. Brentford is not just a place to stay. It is a place to remember.', 'Read Our Story', '/about', 1, 1),
(2, 'amenities', 'builtin', 'Executive Modern Amenities', 'Everything You Need, Done Beautifully', 'Carefully maintained facilities designed for comfort, convenience, and peace of mind throughout your stay.', 'Explore Amenities', '/amenities', 1, 2),
(3, 'rooms', 'builtin', 'Accommodation', 'Our Signature Suites', 'Four thoughtfully curated accommodation categories blending vintage elegance with executive modern comfort.', 'View All Suites', '/rooms', 1, 3),
(4, 'testimonials', 'builtin', 'Guest Voices', 'What Our Guests Say', '', '', '', 0, 4),
(5, 'gallery', 'builtin', 'The Brentford Experience', 'Spaces, Cafe & Interiors', 'Explore our reception, in-house cafe, suites, and classic architectural details.', 'View Full Gallery', '/gallery', 1, 5),
(6, 'offers', 'builtin', 'Packages', 'Packages', '', '', '', 0, 6),
(7, 'location', 'builtin', 'Ungwan Rimi, Kaduna', 'Find Us in Kaduna', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria.', 'Directions & Map', '/location', 1, 7),
(8, 'contact_cta', 'builtin', 'Reservations', 'Book Your Stay', 'Reach out to reserve your suite or plan an event. Our team responds promptly day or night.', 'Reserve Online Now', '/reservations', 1, 8);

-- 6. ROOM CATEGORIES (Exact 4 Categories, Exact Prices, Exact Descriptions & Inclusions from preview NEW.html)
INSERT INTO room_categories (id, code, slug, name, short_description, full_description, base_rate, weekend_rate, max_occupancy, base_occupancy, extra_guest_fee, breakfast_rate, breakfast_included, deposit_percent, min_stay, max_stay, late_checkout_fee, bed_configuration, room_size_sqm, bathroom_facilities, amenities_json, primary_media_id, verification_notes, is_featured, is_published, sort_order) VALUES
(1, 'STD', 'studio-room', 'Studio Room',
 'Warm vintage decor with a queen bed, curated retro furnishings and soft ambient lighting.',
 'Warm vintage decor with a queen bed, curated retro furnishings and soft ambient lighting. Designed for guests who appreciate classic charm alongside executive modern conveniences including Smart TV, high-speed Wi-Fi, an en-suite bathroom, private lounge seating, kitchenette, and breakfast included.',
 70000.00, NULL, 2, 2, 0.00, 0.00, 1, 0.00, 1, 30, 0.00, 'Queen bed', 30, 'En-suite bathroom',
 '["Queen bed & vintage decor","Smart TV & Wi-Fi","En-suite bathroom","Breakfast included"]',
 3, 'Verify before launch: Breakfast included policy.', 1, 1, 1),

(2, 'EXC', 'executive-suite', 'Executive Suite',
 'Spacious executive suite marrying mid-century elegance with a work lounge and rain shower.',
 'Spacious executive suite marrying mid-century elegance with a work lounge and rain shower. Thoughtfully outfitted with a plush king bed, comfortable sitting area, executive work desk, mini bar and coffee set, and full air conditioning.',
 100000.00, NULL, 2, 2, 0.00, 0.00, 0, 0.00, 1, 30, 0.00, 'King bed & sitting area', 44, 'En-suite rain shower',
 '["King bed & sitting area","Executive work desk","Mini bar & coffee set","Air conditioning"]',
 4, 'Verify before launch: Mini bar & coffee set inclusions.', 1, 1, 2),

(3, 'VIP', 'vip-suite', 'VIP Suite',
 'Our grand VIP suite featuring a private lounge, jacuzzi bath and premium service for distinguished guests.',
 'Our grand VIP suite featuring a private lounge, jacuzzi bath and premium service for distinguished guests. Enjoy an expansive king bedroom, dedicated private lounge, jacuzzi bathtub, complimentary dinner, and attentive butler-style service.',
 150000.00, NULL, 3, 2, 0.00, 0.00, 0, 0.00, 1, 30, 0.00, 'King bed & private lounge', 62, 'Jacuzzi bathtub & en-suite bathroom',
 '["King bed & private lounge","Jacuzzi bathtub","Complimentary dinner","Butler-style service"]',
 5, 'Verify before launch: Jacuzzi bathtub, complimentary dinner & butler-style service.', 1, 1, 3),

(4, 'PRS', 'presidential-suite', 'Presidential Suite',
 'The finest address at Brentford, with a sprawling lounge, luxury bath and butler-style service for distinguished guests.',
 'The finest address at Brentford, with a sprawling lounge, luxury bath and butler-style service for true royalty. Featuring a king bed and grand private lounge, luxury jacuzzi bath, complimentary dinner, and dedicated butler-style hospitality.',
 200000.00, NULL, 4, 2, 0.00, 0.00, 0, 0.00, 1, 30, 0.00, 'King bed & grand lounge', 90, 'Luxury jacuzzi bath & en-suite bathroom',
 '["King bed & grand lounge","Luxury jacuzzi bath","Complimentary dinner","Butler-style service"]',
 6, 'Verify before launch: Luxury jacuzzi bath, complimentary dinner & butler-style service.', 1, 1, 4)
ON DUPLICATE KEY UPDATE name = VALUES(name), base_rate = VALUES(base_rate), short_description = VALUES(short_description), full_description = VALUES(full_description);

-- Room Photos
INSERT IGNORE INTO room_photos (category_id, media_id, is_primary, sort_order) VALUES
(1, 3, 1, 1), (1, 13, 0, 2), (1, 14, 0, 3), (1, 15, 0, 4),
(2, 4, 1, 1), (2, 16, 0, 2), (2, 17, 0, 3), (2, 18, 0, 4),
(3, 5, 1, 1), (3, 19, 0, 2), (3, 20, 0, 3), (3, 21, 0, 4), (3, 22, 0, 5),
(4, 6, 1, 1);

-- Physical Room Units (Starter units; confirm exact property inventory in Admin > Rooms)
INSERT IGNORE INTO physical_rooms (id, category_id, room_number, floor_label, status, is_bookable, notes) VALUES
(1, 1, '101', 'Floor 1', 'clean_ready', 1, 'Studio Room unit'),
(2, 1, '102', 'Floor 1', 'clean_ready', 1, 'Studio Room unit'),
(3, 1, '103', 'Floor 1', 'clean_ready', 1, 'Studio Room unit'),
(4, 2, '201', 'Floor 2', 'clean_ready', 1, 'Executive Suite unit'),
(5, 2, '202', 'Floor 2', 'clean_ready', 1, 'Executive Suite unit'),
(6, 3, '301', 'Floor 3', 'clean_ready', 1, 'VIP Suite unit'),
(7, 3, '302', 'Floor 3', 'clean_ready', 1, 'VIP Suite unit'),
(8, 4, '401', 'Top Floor', 'clean_ready', 1, 'Presidential Suite unit');

-- 7. EXACT 7 AMENITIES FROM preview NEW.html
INSERT IGNORE INTO amenities (id, name, icon_key, short_description, full_description, media_id, is_featured, is_verified, is_active, sort_order) VALUES
(1, '24/7 Front Desk', 'concierge', 'Round-the-clock reception and concierge assistance.', 'Round-the-clock reception and concierge assistance at House 1, Queen Amina Road, Ungwan Rimi, Kaduna.', 8, 1, 0, 1, 1),
(2, 'High-Speed Wi-Fi', 'wifi', 'Fast, secure internet across all rooms and lounges.', 'Fast, secure wireless internet available across all suites, workspaces, and lounges.', 13, 1, 1, 1, 2),
(3, 'Cafe', 'cafe', 'In-house cafe serving continental breakfast, coffee and light meals daily.', 'In-house cafe serving continental breakfast, freshly brewed coffee and light meals daily.', 7, 1, 0, 1, 3),
(4, 'Full Air Conditioning', 'climate', 'Individually controlled climate in every suite.', 'Individually controlled air conditioning across every suite and private lounge.', 4, 1, 1, 1, 4),
(5, 'Secure Parking', 'parking', 'Fenced, guarded on-site parking for all guests.', 'Fenced, guarded on-site parking within our Ungwan Rimi premises for all resident guests.', 8, 1, 1, 1, 5),
(6, 'Housekeeping', 'housekeeping', 'Daily cleaning with crisp linens and vintage touches.', 'Daily cleaning with crisp linens, attentive servicing, and vintage hospitality touches.', 14, 1, 1, 1, 6),
(7, 'Power Backup', 'power', 'Uninterrupted electricity, day and night.', 'Uninterrupted electricity day and night so every modern comfort remains available.', 11, 1, 1, 1, 7);

-- 8. CAFE CATEGORIES (Ready for management to add verified menu items & prices in Admin)
INSERT IGNORE INTO cafe_categories (id, name, description, sort_order, is_active) VALUES
(1, 'Continental Breakfast', 'Morning breakfast offerings served at Brentford Cafe.', 1, 1),
(2, 'Coffee & Hot Beverages', 'Freshly brewed coffee and tea selections.', 2, 1),
(3, 'Light Meals & Refreshments', 'Daily light meals and lounge refreshments.', 3, 1);

-- 9. GALLERY ITEMS (100% Real Uploaded Brentford Photography; managed in Admin)
INSERT IGNORE INTO gallery_items (id, media_id, category, caption, is_featured, is_visible, sort_order) VALUES
(1, 8, 'lobby_reception', 'Reception and Front Desk at House 1, Queen Amina Road', 1, 1, 1),
(2, 5, 'suites', 'VIP Suite: Plush King Bed and Warm Wood Accents', 1, 1, 2),
(3, 7, 'cafe_lounge', 'In-House Cafe Interior: Warm Wood Paneling and Dining Lounge', 1, 1, 3),
(4, 19, 'suites', 'VIP Suite: Private Living Room with L-Shaped Sofa', 1, 1, 4),
(5, 4, 'suites', 'Executive Suite: King Bed, Warm Headboard and Golden Drapes', 1, 1, 5),
(6, 20, 'suites', 'VIP Suite: Ambient Tray-Ceiling Lounge and Drapes', 0, 1, 6),
(7, 21, 'suites', 'VIP Suite: Private Kitchenette and Smart TV Lounge', 0, 1, 7),
(8, 22, 'suites', 'VIP Suite: Bedroom TV and Living Room Entrance', 0, 1, 8),
(9, 16, 'suites', 'Executive Suite: Private Chesterfield Lounge and Smart TV', 0, 1, 9),
(10, 17, 'suites', 'Executive Suite: Reclining Lounge Chair and Refreshment Corner', 0, 1, 10),
(11, 18, 'suites', 'Executive Suite: Entertainment Console and Sitting Area', 0, 1, 11),
(12, 3, 'suites', 'Studio Room: Queen Bed, Wood Headboard and En-Suite Bath', 0, 1, 12),
(13, 13, 'suites', 'Studio Room: Plush Armchairs and Smart TV Lounge', 0, 1, 13),
(14, 14, 'suites', 'Studio Room: Spacious Twin-Armchair and Sofa Seating', 0, 1, 14),
(15, 15, 'suites', 'Studio Room: Private Kitchenette with Microwave and Kettle', 0, 1, 15),
(16, 11, 'cafe_lounge', 'Brentford Cafe: Brass Pedestal Tables and Leather Armchairs', 0, 1, 16),
(17, 12, 'cafe_lounge', 'Brentford Cafe: Cozy Leather Banquette Seating', 0, 1, 17);

-- 11. WEBSITE CMS PAGES
INSERT IGNORE INTO website_pages (slug, title, subtitle, hero_media_id, body_html, is_published) VALUES
('about', 'A Retro Soul, A Modern Heart', 'Brentford Retro Apartments | Ungwan Rimi, Kaduna State', 8,
'<p>Tucked away at <strong>House 1, Queen Amina Road</strong> in the serene neighbourhood of Ungwan Rimi, <strong>Brentford Retro Apartments</strong> was conceived for the discerning traveller who appreciates the grace of a bygone era without surrendering a single modern comfort.</p>
<p>Every corner of the hotel echoes classic design: rich tones, ornate detailing and vintage elegance. Yet behind the timeless facade you will find executive-grade amenities, high-speed internet, plush bedding, smart conveniences and impeccable service.</p>
<blockquote>"Old-world warmth, new-world comfort. Brentford is not just a place to stay. It is a place to remember."</blockquote>
<p><em>The Brentford Experience</em></p>', 1),

('privacy-policy', 'Privacy Policy & Data Protection', 'Aligned with the Nigeria Data Protection Act (NDPA) 2023', 8,
'<h2>1. Our Commitment to Your Privacy</h2>
<p>Brentford Retro Apartments, located at House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria, processes personal data in accordance with the <strong>Nigeria Data Protection Act (NDPA) 2023</strong>.</p>
<h2>2. Information We Collect</h2>
<p>When you submit a reservation, send an enquiry, or check in at our front desk, we collect only information required to provide accommodation services: your name, telephone/WhatsApp number, email address (if provided), stay dates, preferred suite, special requests, and payment verification references. We never store raw payment card numbers.</p>
<h2>3. How We Use Your Data</h2>
<ul>
<li>To record, verify, confirm, and manage your room reservation and stay.</li>
<li>To communicate booking confirmations, payment instructions, and stay updates via WhatsApp, phone, email, or SMS.</li>
<li>To maintain statutory hospitality records, security logs, and service quality.</li>
</ul>
<h2>4. Your Rights Under NDPA 2023</h2>
<p>You may request access to, correction of, export of, or erasure/anonymisation of your personal data held by Brentford Retro Apartments by contacting us via our Contact page or WhatsApp desk (+234 812 101 6655).</p>
<h2>5. Cookies</h2>
<p>Essential cookies are used for secure form protection (CSRF) and session handling. Optional analytics cookies are controlled through our privacy consent banner.</p>', 1),

('terms', 'Booking Terms & Conditions', 'Reservation and Stay Policies for Brentford Retro Apartments, Kaduna', 8,
'<h2>1. Reservations & Confirmation</h2>
<p>Every reservation submitted on our website generates an official Booking Reference (e.g., BRA-2026-0001) stored in our reservation database. Bookings are confirmed by management upon room availability check and payment verification.</p>
<h2>2. Check-In & Check-Out</h2>
<p>Standard check-in is from 1:00 PM and check-out is by 12:00 PM (subject to current hotel settings displayed at booking). Valid photo identification is required at reception upon arrival.</p>
<h2>3. Rates & Payments</h2>
<p>Rates are quoted in Nigerian Naira (₦). Payment instructions are issued by our reservations desk via official channels. Manual bank transfers are verified by management before a reservation is marked paid and confirmed.</p>
<h2>4. Cancellations & Modifications</h2>
<p>Please notify our reservations desk via WhatsApp (0812 101 6655) or phone (0905 555 0267) as early as possible for date changes or cancellations. Management may edit exact cancellation deadlines and refund terms in the Admin CMS at any time.</p>', 1);

-- 12. WHATSAPP TEMPLATES
INSERT IGNORE INTO whatsapp_templates (template_key, title, meta_template_name, language_code, body_template, is_approved, is_active) VALUES
('new_reservation', 'Guest New Reservation Request', 'brentford_new_reservation', 'en',
'New Hotel Reservation Request\nHello {{hotel_name}},\nI would like to book a suite.\n\nBooking Reference: {{booking_ref}}\nGuest Name: {{guest_name}}\nGuest Phone: {{guest_phone}}\nSuite: {{room_category}}\nCheck-in: {{check_in}} ({{checkin_time}})\nCheck-out: {{check_out}} ({{checkout_time}})\nGuests: {{guests}}\nNights: {{nights}}\nRate per Night: {{nightly_rate}}\nTotal Amount: {{total_amount}}\nSpecial Requests: {{special_requests}}\n\nPlease confirm availability and share payment details.', 1, 1),

('payment_instructions', 'Payment Instructions to Guest', 'brentford_payment_instructions', 'en',
'Hello {{guest_name}}, thank you for choosing {{hotel_name}}.\n\nYour reservation *{{booking_ref}}* for *{{room_category}}* ({{check_in}} to {{check_out}}, {{nights}} night(s)) has been received.\n\nTotal Amount: {{total_amount}}\nOutstanding Balance: {{balance_due}}\n\nPayment Details:\nBank: {{bank_name}}\nAccount Name: {{bank_account_name}}\nAccount Number: {{bank_account_number}}\n\nPlease reply with your payment reference quoting {{booking_ref}} for verification.', 0, 1),

('booking_confirmed', 'Reservation Confirmed', 'brentford_booking_confirmed', 'en',
'Dear {{guest_name}}, your reservation at {{hotel_name}} is officially *CONFIRMED*.\n\nBooking Reference: {{booking_ref}}\nSuite: {{room_category}} ({{room_number}})\nCheck-in: {{check_in}} from {{checkin_time}}\nCheck-out: {{check_out}} by {{checkout_time}}\nAmount Paid: {{amount_paid}}\nBalance Due: {{balance_due}}\nAddress: {{hotel_address}}\n\nWe look forward to welcoming you.', 0, 1),

('payment_reminder', 'Payment Reminder', 'brentford_payment_reminder', 'en',
'Hello {{guest_name}}, friendly reminder regarding your reservation *{{booking_ref}}* at {{hotel_name}} ({{check_in}} to {{check_out}}).\n\nOutstanding Balance: {{balance_due}}\nPlease reply here if you need any assistance completing payment.', 0, 1),

('arrival_reminder', 'Upcoming Check-in Reminder', 'brentford_arrival_reminder', 'en',
'Hello {{guest_name}}, we look forward to welcoming you to {{hotel_name}} on {{check_in}} (check-in from {{checkin_time}}).\n\nBooking Ref: {{booking_ref}}\nAddress: {{hotel_address}}\nCall reception on {{hotel_phone}} if you need directions.', 0, 1),

('cancellation_notice', 'Cancellation & Refund Notice', 'brentford_cancellation', 'en',
'Dear {{guest_name}}, your reservation *{{booking_ref}}* at {{hotel_name}} ({{check_in}} to {{check_out}}) has been cancelled.\n\nIf a refund applies, our team will update you with the refund reference.', 0, 1);

-- 13. SEO METADATA FOR ALL PUBLIC PAGES (Zero em dashes)
INSERT IGNORE INTO seo_metadata (page_key, meta_title, meta_description, canonical_path, og_title, og_description, og_media_id, robots_directive, schema_type) VALUES
('home', 'Brentford Retro Apartments | Boutique Hotel & Serviced Apartments in Ungwan Rimi, Kaduna', 'Brentford Retro Apartments combines classic design and vintage elegance with executive modern amenities at House 1, Queen Amina Road, Ungwan Rimi, Kaduna State.', '/', 'Brentford Retro Apartments | Kaduna', 'Where Classic Charm Meets Executive Luxury in Ungwan Rimi, Kaduna.', 3, 'index, follow', 'Hotel'),
('about', 'Our Story | Brentford Retro Apartments Kaduna', 'Discover Brentford Retro Apartments at House 1, Queen Amina Road, Ungwan Rimi, Kaduna. Old-world warmth meets new-world executive comfort.', '/about', 'About Brentford Retro Apartments', 'A Retro Soul, A Modern Heart in Kaduna.', 8, 'index, follow', 'AboutPage'),
('rooms', 'Our Signature Suites | Brentford Retro Apartments Kaduna', 'Explore Studio Rooms, Executive Suites, VIP Suites, and Presidential Suites at Brentford Retro Apartments in Ungwan Rimi, Kaduna.', '/rooms', 'Our Signature Suites | Brentford Retro Apartments', 'Compare suites and rates in Kaduna.', 3, 'index, follow', 'Hotel'),
('reservations', 'Book Your Stay | Reservations at Brentford Retro Apartments Kaduna', 'Check suite availability and submit your reservation online at Brentford Retro Apartments, Ungwan Rimi, Kaduna with integrated WhatsApp confirmation.', '/reservations', 'Book Your Stay | Brentford Retro Apartments', 'Direct suite reservations in Ungwan Rimi, Kaduna.', 8, 'index, follow', 'ReservationPackage'),
('amenities', 'Executive Modern Amenities | Brentford Retro Apartments Kaduna', '24/7 Front Desk, High-Speed Wi-Fi, Cafe, Full Air Conditioning, Secure Parking, Housekeeping, and Power Backup at Brentford Retro Apartments Kaduna.', '/amenities', 'Amenities | Brentford Retro Apartments', 'Everything You Need, Done Beautifully.', 7, 'index, follow', 'Hotel'),
('cafe', 'In-House Cafe & Lounge | Brentford Retro Apartments Kaduna', 'In-house cafe serving continental breakfast, coffee and light meals daily at Brentford Retro Apartments, Ungwan Rimi, Kaduna.', '/cafe', 'Brentford Cafe & Lounge', 'Continental breakfast, coffee and light meals daily.', 7, 'index, follow', 'Restaurant'),
('gallery', 'Photo Gallery | Brentford Retro Apartments Kaduna', 'Explore photographs of our suites, reception, cafe, and interiors at Brentford Retro Apartments in Ungwan Rimi, Kaduna.', '/gallery', 'Gallery | Brentford Retro Apartments', 'Inside Brentford Retro Apartments, Kaduna.', 13, 'index, follow', 'ImageGallery'),
('location', 'Location & Directions | House 1, Queen Amina Road, Ungwan Rimi, Kaduna', 'Find Brentford Retro Apartments at House 1, Queen Amina Road, Ungwan Rimi, Kaduna State with Google Maps and arrival information.', '/location', 'Location | Brentford Retro Apartments Kaduna', 'House 1, Queen Amina Road, Ungwan Rimi, Kaduna State.', 8, 'index, follow', 'LodgingBusiness'),
('contact', 'Contact & Reservations | Brentford Retro Apartments Kaduna', 'Contact Brentford Retro Apartments on WhatsApp (0812 101 6655), telephone (0905 555 0267), or submit an online enquiry.', '/contact', 'Contact Brentford Retro Apartments', 'Reservations, enquiries and guest support in Kaduna.', 8, 'index, follow', 'ContactPage'),
('privacy-policy', 'Privacy Policy (NDPA 2023) | Brentford Retro Apartments', 'How Brentford Retro Apartments safeguards guest personal data under the Nigeria Data Protection Act 2023.', '/privacy-policy', 'Privacy Policy | Brentford Retro Apartments', 'NDPA 2023 Guest Privacy Policy.', 8, 'index, follow', 'WebPage'),
('terms', 'Booking Terms & Conditions | Brentford Retro Apartments', 'Official reservation, check-in, payment, and cancellation terms for Brentford Retro Apartments, Kaduna.', '/terms', 'Booking Terms | Brentford Retro Apartments', 'Reservation and stay terms.', 8, 'index, follow', 'WebPage');
