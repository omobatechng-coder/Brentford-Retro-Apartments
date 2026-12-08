# Administrator Setup & Daily Hotel Operations Guide

## 1. The Three Initial Administrator Accounts (RBAC)
During first-time setup (`/setup.php`), management configures exactly three administrator accounts with separated operational permissions:

| Role | Access Scope |
|---|---|
| **General Manager (Super Admin)** | Full access across all 22 modules including Pricing, Payments, Staff Accounts, System Settings, and Database Backups. |
| **Front Desk & Operations Manager** | Overview, Front Desk Ops, Reservations, Booking Calendar, Rooms (view), Housekeeping, Maintenance, Guest CRM, WhatsApp Hub, Communications, Enquiries, Feedback, and Café. *(Restricted from System Settings, User Creation & Backups.)* |
| **Finance & Content Manager** | Overview, Reservations (view), Payments, Invoices & Receipts, Rates & Policies, Financial Reports & Analytics, Media Library, Homepage & Hero, Pages/Gallery/FAQs, Café, Amenities, Offers, and SEO. |

### Enabling Two-Factor Authentication (2FA)
Every administrator can enable RFC 6238 TOTP 2FA (Google Authenticator / Authy) under **Admin → Admin Accounts & 2FA**.

---

## 2. Pre-Launch Management Verification Checklist
On first login, the **Operational Overview** highlights items migrated from `preview NEW.html` that management should confirm or edit before public launch:
1. **Official Bank Account Details** (*System Settings → Bank Transfer*) so WhatsApp payment instructions and invoices include your live account number.
2. **Check-in / Check-out Times** (*System Settings*): Currently `1:00 PM` / `12:00 PM` (migrated from `preview NEW.html`). Change in one place if management prefers `12:00 PM` / `11:00 AM`.
3. **Suite Inclusions & Facilities to Confirm**:
   - Studio Room: Breakfast included
   - Executive Suite: Mini bar & coffee set
   - VIP Suite & Presidential Suite: Jacuzzi bathtub, complimentary dinner, butler-style service
   - Amenities: 24/7 Front Desk & In-house Café hours/menu
4. **Replace Default Photography with Property Photos**: Open **Admin → Media Library** and click **Replace** on any hero, room, reception, or café image to update the entire site instantly with zero broken links.

---

## 3. Daily Operational Workflow
1. **Morning Review (Overview & Front Desk):** Check Today's Arrivals, Today's Departures, Pending Reservations, and Rooms Awaiting Cleaning.
2. **Handling Website Bookings & WhatsApp:**
   - Every guest submission is stored in MySQL with a unique reference (`BRA-YYYY-NNNN`) and opens WhatsApp with full stay details.
   - Open the booking in **Admin → Reservations**, send **Payment Instructions** via WhatsApp, and verify funds in your bank statement.
   - Record the transfer in **Payments** and click **Verify & Confirm** — this automatically confirms the reservation, updates balance due, and issues an official printable **Receipt**.
   - Click **Send Confirmation** via WhatsApp to notify the guest.
3. **Check-In & In-House Management:**
   - On arrival, click **Check In** in **Front Desk Ops** (system prevents check-in into dirty or maintenance rooms).
   - Use inline controls for **Room Transfers**, **Stay Extensions** (auto-recalculates nights & balance), or **Walk-In Registrations**.
4. **Check-Out & Housekeeping Automation:**
   - Clicking **Check Out** automatically marks the physical room `Dirty` and creates a high-priority task in **Housekeeping**.
   - Once cleaned and inspected (`Completed`), the room automatically returns to `Clean & Ready`.
5. **Maintenance Blocking:**
   - Logging a fault in **Maintenance** with *"Mark room under Maintenance"* checked immediately removes that physical unit from online availability until marked `Resolved`.
