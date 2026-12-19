# EventEase – Multi-Tenant Event Booking & Management Platform

A database-driven web application where many event companies (tenants) each run a private
workspace, and customers discover and book all their events in one place.

**Stack:** HTML5, CSS3, vanilla JavaScript, core PHP 8, MongoDB (official `mongodb` PHP extension).
No frameworks, no CSS/JS libraries, no Composer packages.

---

## 1. Run it (XAMPP on Windows)

1. Put this folder in `C:\xampp\htdocs\` (any folder name works; links adapt automatically).
2. Make sure the **MongoDB Server** Windows service is running (port 27017).
3. `C:\xampp\php\php.ini` must contain `extension=mongodb` (already enabled on this laptop).
4. Start **Apache** in the XAMPP Control Panel.
5. Open `http://localhost/<folder>/` → you are sent to **setup.php** → click
   **Create database with sample data**.

To use another MongoDB address, change `MONGO_URI` in `config/database.php`.

### Sample accounts (sample data only)

| Role | Email | Password |
| --- | --- | --- |
| Super admin | admin@eventease.pk | Admin@123 |
| Tenant admin – Royal Occasions | owner@royaloccasions.pk | Tenant@123 |
| Tenant admin – TechSummit Pakistan | owner@techsummit.pk | Tenant@123 |
| Tenant admin – SoundWave Live | owner@soundwave.pk | Tenant@123 |
| Tenant admin – Bloom Birthday Studio (pending) | owner@bloombirthdays.pk | Tenant@123 |
| Staff – Royal Occasions | manager@royaloccasions.pk | Staff@123 |
| Staff – TechSummit | manager@techsummit.pk | Staff@123 |
| Customers | ayesha@ / bilal@ / sara@ / usman@ / fatima@ / hamza@example.com | Customer@123 |

Demo payments: any 16-digit card with a future expiry (e.g. 4111 1111 1111 1111, 12/29, 123).
A card ending in **0000** or wallet **03000000000** is declined on purpose.

---

## 1b. Put it online (GitHub + Vercel)

The project ships with a `Dockerfile.vercel`, `vercel.json` and `Caddyfile`, so Vercel runs it as a
container (PHP 8.4 + FrankenPHP + the mongodb extension). Nothing in the code
needs changing between XAMPP and Vercel.

1. **Online database:** create a free cluster on MongoDB Atlas. Add a database
   user, allow network access from anywhere (`0.0.0.0/0`), and copy the
   connection string (`mongodb+srv://...`).
2. **GitHub:** push this folder to a GitHub repository.
3. **Vercel:** New Project, then import the repository. Vercel picks the Container preset from `Dockerfile.vercel` (leave Framework Preset as detected).
4. In the Vercel project, open Settings, then Environment Variables, and add:
   - `MONGO_URI` = the Atlas connection string (it holds a password, so it lives only here)
   - `MONGO_DB`  = `eventease_platform`
5. Deploy, then open `https://<your-project>.vercel.app/setup.php` and click
   **Create database with sample data**.

What changes online, by design:
- Logins (sessions) are stored in MongoDB (`sessions` collection), so they survive
  across Vercel's servers.
- Uploaded images are stored in MongoDB (`files` collection) and served by `media.php`,
  because Vercel's disk is wiped between requests.
- Emails are still saved in the outbox; real delivery needs an email service.

## 2. Architecture

```
Browser (HTML/CSS/JS)
   │  public site + customer portal  │  tenant workspace  │  super admin panel
   ▼
PHP pages ── includes/functions.php  (escaping, CSRF, uploads, email, logs)
          ── includes/auth.php       (session login, require_role, can)
          ── includes/tenant.php     (TENANT ISOLATION helpers)
          ── config/database.php     (all MongoDB code: db_find, db_insert, ...)
   ▼
MongoDB database "eventease_platform"  (one shared database, records separated by tenantId)
```

### How multi-tenancy works (shared database, logical isolation)

1. Registering a business creates a `tenants` document. Its `_id` **is the tenantId**.
   The owner becomes the first `tenant_admin` with that tenantId.
2. At login the tenantId and role are read **from the database** into the PHP session.
   They are never taken from a form or URL.
3. Tenant pages never call `db_find()` directly. They call `tenant_find()`, `tenant_update()`,
   `tenant_delete()`, `tenant_insert()` and `tenant_find_or_deny()` in `includes/tenant.php`,
   which **always add `tenantId = session tenant`** to the query.
4. A record from another company therefore never matches; the attempt is logged as
   `cross_tenant_blocked` in the activity log.
5. Staff are limited further by permissions (`events`, `bookings`, `customers`) and by the
   events assigned to them (`assignedStaff`).
6. Only `active` tenants appear publicly. `pending` tenants can set up drafts;
   `suspended`/`deactivated` tenants cannot log in.

**Proof:** log in as the super admin and open `tests/isolation.php` – it attacks Tenant B's
events, bookings, customers, venues and payments from Tenant A (and the reverse) and shows
every attempt failing.

---

## 3. MongoDB collections

| Collection | What it stores |
| --- | --- |
| tenants | One document per event company: name, slug, logo, brand colour, contact, status |
| users | Every login: super admin, tenant admins, staff (with permissions), customers |
| categories | Event types; `tenantId: null` = platform-wide, otherwise the tenant's own |
| venues | A tenant's halls/lawns: address, city, capacity, facilities, image, availability |
| events | A tenant's events: date, time, venue, price, capacity, **availableSeats**, status |
| customers | A tenant's own record of a person who booked with it (notes, blocked/active) |
| bookings | Ticket orders: reference, quantity, total, status, one-time `formToken` |
| payments | Each (simulated) payment attempt: method, last 4 digits only, status, reference |
| notifications | In-app messages per user with read/unread state |
| activity_logs | Audit trail: who did what, including blocked cross-tenant attempts |
| reviews | 1–5 star reviews by customers who attended (sample ones are labelled) |
| password_resets | One-time reset tokens, stored hashed, 30-minute expiry |
| email_outbox | A copy of every email sent (works without an SMTP server) |
| sessions | Logged-in sessions (so logins work on Vercel's many servers) |
| files | Uploaded logos and images, served by `media.php` |

Indexes (see `database/indexes.php`): unique `users.email`, `tenants.slug`,
`bookings.reference`, `bookings.formToken`, `customers(tenantId,userId)`,
`reviews(userId,eventId)`, plus query indexes on `tenantId`, `status`, `eventDate`.

---

## 4. Roles

| Role | Can do |
| --- | --- |
| super_admin | Activate/suspend/deactivate tenants, manage users and platform categories, see all events, bookings, revenue, activity log, email outbox |
| tenant_admin | Everything inside its own tenant: events, venues, bookings, customers, payments, analytics, staff, settings and branding |
| staff | Only ticked areas, and only events assigned to them |
| customer | Browse, search, book, pay (demo), e-tickets, cancel up to 24 h before, review attended events, profile |

---

## 5. Key workflows

**Booking (no overbooking, no duplicates)**
1. `customer/book.php` creates a *pending* booking. The form carries a one-time token saved
   on the booking; a unique index makes a second identical submit impossible.
2. `customer/checkout.php` validates the (demo) payment in PHP and JS.
3. `includes/booking.php → confirm_booking()` runs ONE atomic MongoDB `findAndModify`:
   *subtract the seats only if `availableSeats >= quantity`*. Two buyers can never get the
   same last seat. Then the booking becomes *confirmed*, the tenant's customer record is
   created, notifications and the confirmation email are sent.

**Cancellation:** seats are returned with `$inc`, the payment becomes `refund_pending`,
customer and tenant are notified. Customers can cancel until 24 hours before the start.

---

## 6. Security checklist

- `password_hash()` / `password_verify()`; 8+ characters with a letter and a number
- `session_regenerate_id()` after login, HttpOnly + SameSite cookies, 30-minute timeout
- Role and account/tenant status re-checked on every protected page
- CSRF token on every POST form (and on the logout link)
- All output escaped with `htmlspecialchars()` (`e()`); JS builds HTML only from escaped data
- Inputs cast to strings/numbers, so `field[$ne]=x` cannot become a MongoDB operator
- Uploads: JPG/PNG/WebP checked with `finfo`, 2 MB limit, random names, PHP blocked in `uploads/`
- `config/`, `includes/`, `database/` blocked from the browser by `.htaccess`
- Friendly error page; details go to the PHP error log only
- Payments are clearly marked as demo; only the last 4 card digits are stored

---

## 7. Folder structure

```
index.php events.php event-details.php organizer.php help.php
login.php register.php register-business.php forgot-password.php reset-password.php
notifications.php account.php setup.php
config/database.php           MongoDB connection + db_* helpers
includes/                     functions, auth, tenant, booking, analytics, layouts, icons
auth/                         login, register, business registration, logout
customer/                     dashboard, bookings, checkout, ticket, review, profile
tenant/                       dashboard, events, bookings, customers, venues, payments,
                              analytics, staff, settings
admin/                        dashboard, tenants, users, events, bookings, categories,
                              activity log, email outbox
api/                          events (live search), seats, analytics, notifications (JSON)
assets/css, assets/js         style.css, dashboard.css, main.js, charts.js, dashboard.js
database/                     indexes.php, seed.php
tests/isolation.php           automated tenant-isolation test
uploads/                      logos, event and venue images
```

Images: free-licence photos from Unsplash (hotlinked), or files uploaded by tenants.
