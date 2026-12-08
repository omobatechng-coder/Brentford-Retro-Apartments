# Quality Assurance, Multi-Device & Live Staging Testing Report

**Platform:** Brentford Retro Apartments — Complete Hotel Website & Management Platform  
**Live HTTPS Staging URL:** `https://brentford-retro-staging.onrender.com`  
**Stack Tested:** Apache 2.4, PHP 8.3, MariaDB 10.11 (MySQL-compatible), Vanilla HTML5 / CSS3 / JavaScript (zero Node.js runtime)  
**Test Coverage:** Automated Backend Suite (35/35), Live HTTPS Multi-Device Responsive Audit (7/7 viewports), and Live HTTPS Functional Acceptance Suite (18/18 workflows)

---

## 1. Live HTTPS Multi-Device Compatibility Report (7 / 7 Viewports PASSED)

Tested directly on `https://brentford-retro-staging.onrender.com/`:

| Device Class | Viewport | Rendered Width | Horizontal Overflow | Visible Images Loaded | Console / >=400 Errors | Result |
| --- | --- | --- | --- | --- | --- | --- |
| Large Desktop | `1920 × 1080` | `1905 px` | None (`<= 1920`) | `15 / 15` (0 broken) | `0 / 0` | **PASS** |
| Laptop / MacBook | `1440 × 900` | `1425 px` | None (`<= 1440`) | `15 / 15` (0 broken) | `0 / 0` | **PASS** |
| Tablet Landscape / iPad | `1024 × 768` | `1009 px` | None (`<= 1024`) | `15 / 15` (0 broken) | `0 / 0` | **PASS** |
| Tablet Portrait / iPad | `768 × 1024` | `753 px` | None (`<= 768`) | `15 / 15` (0 broken) | `0 / 0` | **PASS** |
| Large Mobile (iPhone Pro Max / Android) | `430 × 932` | `415 px` | None (`<= 430`) | `15 / 15` (0 broken) | `0 / 0` | **PASS** |
| Mobile (iPhone 14/15) | `390 × 844` | `375 px` | None (`<= 390`) | `15 / 15` (0 broken) | `0 / 0` | **PASS** |
| Compact Android Mobile | `360 × 800` | `345 px` | None (`<= 360`) | `15 / 15` (0 broken) | `0 / 0` | **PASS** |
| Admin Dashboard Mobile | `390 × 844` | `375 px` | None (`<= 390`) | All thumbnails loaded | `0 / 0` | **PASS** |

Additional mobile checks verified at `390 × 844`:
- Mobile navigation drawer toggle (`aria-expanded` true/false) expands all 9 navigation links cleanly.
- Booking search bar, floating WhatsApp button, and sticky mobile `Call Desk` / `Book Your Suite` bottom bar render without overlap or text clipping.
- Admin dashboard mobile drawer (`#sidebarToggle`) opens and closes cleanly with responsive scrollable tables.

---

## 2. Live HTTPS Functional Acceptance Report (18 / 18 Workflows PASSED)

Executed end-to-end against `https://brentford-retro-staging.onrender.com` with live MariaDB database persistence:

| # | Live Workflow Tested | Result | Verified Outcome |
|---|---|---|---|
| 1 | Open Homepage (`/`) | **PASS** | HTTP 200, HTTPS, staging banner, `<meta name="robots" content="noindex, nofollow">`, Brentford Retro Apartments branding, and all 4 suite prices (₦70,000 / ₦100,000 / ₦150,000 / ₦200,000) |
| 2 | Browse Accommodation (`/rooms`) | **PASS** | All 4 suites rendered with live physical unit availability counts (`3`, `2`, `2`, `1`) |
| 3 | Individual Room Page (`/rooms/executive-suite`) | **PASS** | Specs, gallery thumbnails, and live `/api/quote` dynamic rate calculation verified (`1 night = ₦100,000` → `2 nights = ₦200,000`, 50% deposit `₦100,000`) |
| 4 | Room Photographs & Lightbox | **PASS** | Secondary thumbnail switched main room photo; lightbox opened and closed cleanly |
| 5 | Submit Test Reservation (`/reservations`) | **PASS** | Step 2 & Step 3 suite selection synced; submitted test reservation for `Test Reviewer` (`Executive Suite`) |
| 6 | Generate Unique Booking Reference | **PASS** | Created `BRA-2026-0001` (`Room 201`, `Pending`, `Unpaid`) with zero PHP warnings |
| 7 | Reservation Enters Admin Dashboard | **PASS** | Appeared immediately in Operational Overview (`Pending Reservations: 1`) and Reservations table |
| 8 | Accurate WhatsApp Message Generation | **PASS** | Verified `https://wa.me/2348121016655?text=...` contains `BRA-2026-0001`, `Test Reviewer`, `Executive Suite`, `Room 201`, check-in/out dates & times, and `₦100,000` |
| 9 | Update Room Availability (`/admin?module=housekeeping`) | **PASS** | Room `103` marked `Maintenance` → `Blocked`, then restored to `Clean Ready` → `Yes` |
| 10 | Edit Room Price (`/admin?module=rooms`) | **PASS** | Studio Room updated `₦70,000` → `₦74,000`, immediately reflected publicly on `/rooms`, then restored to `₦70,000` |
| 11 | Upload New Room Photograph | **PASS** | Uploaded JPEG into Studio Room gallery (`Suite Photographs (4)`), verified thumbnail rendered, then cleanly removed |
| 12 | Replace Homepage Hero Photo & Edit Content | **PASS** | Uploaded new Hero Slide 1 photo + edited eyebrow, verified live on `/`, restored original Hero Lobby photo + eyebrow, and deleted temp media with zero broken image links |
| 13 | Record & Verify Test Payment | **PASS** | Recorded `₦50,000` Bank Transfer (`Pending Verification` — never auto-paid), clicked `Verify & Confirm` → payment `Verified`, booking `Confirmed` (`Deposit Paid`, `Bal: ₦50,000`) |
| 14 | Generate Printable Invoice & Receipt | **PASS** | Auto-issued `RCP-2026-0001` on verification + generated `INV-2026-0001`; opened Print/PDF view confirming official branding, address, guest, and `₦50,000.00` balance |
| 15 | Check-In & Check-Out | **PASS** | Transitioned `BRA-2026-0001` to `Checked In` then `Checked Out` cleanly |
| 16 | Housekeeping Task Completion | **PASS** | Verified auto-created `Checkout Clean` task for `Room 201` (`Dirty`); marked `Completed` → `Room 201` returned to `Clean Ready` |
| 17 | Administrator RBAC Permissions | **PASS** | Signed in as `frontdesk_brentford`; `/admin?module=settings` and `/admin?module=backups` blocked with Access Denied; `/admin?module=frontdesk` loaded HTTP 200 |
| 18 | Reset Staging Test Data | **PASS** | Super Admin executed `Reset Staging Test Data`; dashboard returned to clean 0-booking baseline and homepage verified 15/15 images loaded with 0 errors |

---

## 3. Staging Security & Health Verification
- `GET /healthz`: `HTTP/2 200` → `{"ok":true,"database":"connected","environment":"staging"}`
- `GET /robots.txt`: `User-agent: * / Disallow: /` + `X-Robots-Tag: noindex, nofollow` header on all staging responses
- `GET /setup.php`: `HTTP 403` (locked after initialization)
- Private files (`/app/Database.php`, `/config/config.example.php`, `/storage/backups/`): all `HTTP 404` (outside Apache `DocumentRoot`)
- Automated Backend Suite: **35 / 35 PASSED** (double-booking prevention via `SELECT ... FOR UPDATE`, temporary hold expiry, brute-force lockout, TOTP 2FA, payment idempotency, ADR/RevPAR financial reports, SQL backup & verified restoration).

---

## 4. Defects Found & Resolved During Live Staging QA
1. **Apache `DirectorySlash` Reverse-Proxy Redirect on `/admin`:** Fixed by setting `DirectorySlash Off` + direct `RewriteRule ^admin/?$ admin/index.php [QSA,L]` in `public/.htaccess` and `UseCanonicalName Off` in `staging/apache-vhost.conf`. Verified `/admin` redirects cleanly to `/admin?module=login` over HTTPS without exposing internal port `:10000`.
2. **PHP/MySQL Timezone Consistency:** Updated hold expiry and password reset queries to bind PHP `Africa/Lagos` timestamps instead of MySQL `NOW()`.
3. **Dynamic OG Metadata & Cookie Banner Placement:** Guarded optional OG keys on 404/booking confirmation views and positioned the NDPA cookie banner clear of hero CTAs.
4. **Bidirectional Reservations Suite Highlight:** Synced Step 2 suite card highlights with both button clicks and Step 3 dropdown changes.
