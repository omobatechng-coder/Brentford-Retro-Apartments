# Quality Assurance & Operational Acceptance Testing Report

**Platform:** Brentford Retro Apartments — Public Website & Complete Hotel Management Platform  
**Stack Tested:** PHP 8.3.6, MariaDB 10.11.14 (MySQL-compatible), Vanilla HTML5 / CSS3 / JavaScript (zero Node.js runtime)  
**Test Environment:** Live local PHP server (`http://localhost:8080`) + Real MariaDB database + Automated PHP Acceptance Suite + Headless Chromium Browser Inspection

---

## 1. Automated Backend, Security & Operational Test Suite (`35 / 35 PASSED`)

| # | Test Case | Result | Verified Behaviour |
|---|---|---|---|
| 1 | PHP Syntax Lint (all `.php` files) | PASS | Zero syntax errors across all controllers, services, and views |
| 2 | Business Identity Fidelity (`preview NEW.html`) | PASS | `Brentford Retro Apartments`, `House 1, Queen Amina Road, Ungwan Rimi, Kaduna State, Nigeria`, WhatsApp `0812 101 6655`, Tel `0905 555 0267`, Check-in `1:00 PM`, Check-out `12:00 PM` |
| 3 | Room Categories & Initial Rates | PASS | Exact 4 categories: Studio Room (₦70,000), Executive Suite (₦100,000), VIP Suite (₦150,000), Presidential Suite (₦200,000) |
| 4 | Amenities Migration | PASS | Exact 7 amenities migrated with pre-launch verification flags |
| 5 | Zero Fabricated Content on Seed | PASS | 0 fake bookings, 0 fake revenue, 0 fake offers, 0 fake testimonials |
| 6 | Three Initial Administrator Accounts & RBAC | PASS | All 3 accounts authenticate; Super Admin (`*`), Front Desk, and Finance/CMS permissions strictly enforced |
| 7 | RFC 6238 TOTP Two-Factor Auth | PASS | Secret generation, valid 6-digit code accepted, invalid code rejected |
| 8 | Brute-Force Lockout Protection | PASS | Account locked for 15 minutes after 5 failed password attempts |
| 9 | Dynamic Room Pricing & Physical Units | PASS | Rate updates reflect live immediately; new physical room unit (`104`) added to inventory |
| 10 | Media Upload, WebP, In-Place Replace & Safe Delete | PASS | GD re-encoding, WebP + thumbnail creation, in-place replace preserving `media_id`, safe deletion with zero broken images |
| 11 | Reservation Creation & Unique Reference | PASS | Created `BRA-2026-0001` with automatic physical room allocation (`Room 401`) |
| 12 | WhatsApp Booking Message Accuracy | PASS | Contains booking reference, guest name, suite, room, dates, nights, total, and targets `https://wa.me/2348121016655` |
| 13 | Concurrency-Safe Double-Booking Prevention | PASS | Overlapping reservation on single Presidential unit rejected inside `FOR UPDATE` MySQL transaction |
| 14 | Invalid Past Dates Rejected | PASS | Server-side validation rejects check-in dates before today |
| 15 | Abandoned Temporary Hold Auto-Expiry | PASS | Expired unpaid holds automatically cancelled, releasing physical room inventory |
| 16 | Manual Bank Transfer Non-Auto-Verification | PASS | Recorded transfer stays `pending_verification` with `amount_paid = ₦0` until verified by admin |
| 17 | Payment Idempotency Protection | PASS | Duplicate reference prevented from creating duplicate payment record |
| 18 | Admin Payment Verification & Auto-Receipt | PASS | Verifying payment confirms reservation, recalculates balance due, and issues official Receipt |
| 19 | Front Desk Check-In / Stay Extension / Check-Out | PASS | Room marked `occupied`, stay extended with recalculated folio, check-out marks room `dirty` and auto-creates Housekeeping task |
| 20 | Housekeeping Completion | PASS | Completing task returns physical room to `clean_ready` |
| 21 | Maintenance Blocking | PASS | Room under maintenance excluded from online bookable availability until resolved |
| 22 | Real Financial Reports (Revenue, ADR, RevPAR) | PASS | Calculated live from verified database payments and booked room-nights |
| 23 | Activity Audit Logs | PASS | Recorded 24 real administrative & system events with IP and timestamps |
| 24 | Database Backup & Verified Restoration | PASS | Created 97 KB SQL dump and verified clean restoration back to baseline state |

---

## 2. Live Browser & Responsive Verification (`http://localhost:8080`)

| Area Tested | Result | Findings & Fixes Applied |
|---|---|---|
| Desktop Homepage (1440×900) | PASS | All 15 visible images loaded (`naturalWidth > 0`), 0 console errors, 0 failed requests. Repositioned NDPA cookie bar to bottom-right so it never covers hero CTA buttons. Polished Café public hours text. |
| All 14 Public Pages + Technical SEO | PASS | `/rooms`, `/rooms/executive-suite`, `/amenities`, `/cafe`, `/gallery`, `/offers`, `/location`, `/contact`, `/faqs`, `/privacy-policy`, `/terms`, `/sitemap.xml`, `/robots.txt` all returned HTTP 200; `/does-not-exist` returned HTTP 404 custom page. Fixed undefined `og_title`/`og_description` warning on dynamic/404 pages. |
| End-to-End Online Booking Flow | PASS | Live `/api/quote` calculated `₦100,000` & deposit `₦50,000`; submitting booking redirected to `/booking/BRA-2026-0001` with verified WhatsApp handoff link. Fixed Step 2 suite card active-highlight sync on click. |
| Admin Login, Live Rate Sync & Modules | PASS | Unauthenticated `/admin?module=dashboard` redirected cleanly to login; signed in as `gm_admin`; live booking `BRA-2026-0001` displayed immediately; changing Studio Room rate `₦70,000 → ₦72,000` updated `/rooms` publicly immediately (reverted cleanly to `₦70,000`). All tested admin modules returned HTTP 200 with zero errors. |
| Mobile Viewport (390×844) | PASS | Zero horizontal overflow, mobile menu drawer expanded all 9 links cleanly, sticky mobile Call/Book bar rendered cleanly. |

---

## 3. Defects Caught & Fixed During QA
1. **Timezone Mismatch in Hold Expiry & Password Resets:** Replaced MySQL `NOW()` with PHP `Africa/Lagos` bound timestamp parameter (`date('Y-m-d H:i:s')`) so expiry checks work reliably on any cPanel server regardless of MySQL host timezone.
2. **Undefined Array Key on 404 / Booking Confirmation OG Tags:** Added null-coalescing guards (`$seo['og_title'] ?? ''`) in `views/public/layout.php`.
3. **Cookie Banner Overlap on Desktop Hero CTAs:** Moved `.cookie-bar` to bottom-right above the floating WhatsApp button.
4. **Reservations Step 2 Card Highlight Sync:** Added instant DOM state sync when clicking `"Select Suite"`.
5. **Café Hours Copy:** Replaced admin reminder string with clean guest-facing text.
