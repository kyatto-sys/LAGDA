# LAGDA — Campus Gate-Entry System

**L**ogging **A**utomation for **G**ate-entry **D**ata **A**cquisition

A campus gate-entry system that manages which students, vehicles, and visitors
may enter the school through the gate. It has two major parts that work
together:

- **The website** — a Laravel 12 web app with three panels (Student, Admin,
  Guard) and a public JSON API consumed by the gate hardware.
- **The gate hardware** — a solar-powered Raspberry Pi 4 kiosk that scans QR
  codes (GM67 barcode reader), detects vehicles without QR (YOLOv8n + USB
  webcam), shows student info on a 7" DSI LCD, and stays online via Wi-Fi with
  4G LTE (FS-MCore A7670C) fallback.

The kiosk is **offline-first**: it keeps a local SQLite cache of
students/vehicles so QR scanning keeps working with no internet. When
connectivity returns, a sync worker pushes pending entries to the website and
pulls fresh student data.

```
                    ┌─────────────────────────────────────────┐
                    │            WEBSITE (Hostinger)          │
                    │   Laravel 12 + MySQL (online DB)        │
                    │   Student / Admin / Guard Panels        │
                    │   Public API: /api/... (yolo.token)     │
                    └───────────────┬─────────────────────────┘
                                    │ HTTPS (Wi-Fi or 4G)
                    ┌───────────────▼─────────────────────────┐
                    │          RASPBERRY PI 4 KIOSK           │
                    │  ┌───────────────────────────────────┐  │
                    │  │  Local SQLite cache (students,    │  │
                    │  │  vehicles, guest_slots,           │  │
                    │  │  pending_entries)                 │  │
                    │  └───────────────────────────────────┘  │
                    │  GM67 QR reader → scan → display on LCD │
                    │  Webcam + YOLOv8n → violation frames    │
                    │  Sync worker → pending queue → upload   │
                    │  Connectivity manager → Wi-Fi ↔ 4G      │
                    └─────────────────────────────────────────┘
```

> The kiosk software lives in its own repository — see
> [pi-kiosk](https://github.com/nissycode/pi-kiosk). This README covers the
> **website** side.

## Layout (standard Laravel 12 structure)

```
LAGDA/
├── app/
│   ├── Console/Commands/      artisan commands (admin:create, …)
│   ├── Helpers/CodingDay.php  number-coding calculator (mirrored in pi-kiosk)
│   ├── Http/Controllers/      panel + API controllers
│   │   ├── Admin/             admin panel controllers
│   │   ├── Api/               machine-to-machine API (Sync, VehicleLog)
│   │   ├── Guard/             guard panel controllers
│   │   ├── Student/           student panel controllers
│   │   └── Auth/              Breeze auth controllers
│   ├── Http/Middleware/       yolo.token, admin/guard guards, inactivity
│   ├── Mail/                  credentials / vehicle / additional-vehicle emails
│   ├── Models/                Eloquent models (User, Vehicle, EntryLog, …)
│   └── Notifications/         custom password reset template
├── bootstrap/                 Laravel bootstrapping
├── config/                    settings (incl. app.yolo_api_token)
├── database/
│   ├── migrations/            schema (33 migrations — see table list below)
│   └── seeders/               admin, guard, guest slots, database
├── public/                    web root (index.php, build/, images/)
├── resources/
│   ├── css/                   stylesheets (admin, guard, auth pages)
│   ├── js/                    Alpine + bootstrap + PH location data
│   └── views/                 Blade templates for all panels
├── routes/
│   ├── web.php                browser routes (student/admin/guard pages)
│   ├── api.php                token-protected JSON endpoints for the kiosk
│   └── auth.php               Breeze auth routes
├── storage/                   logs, sessions, cache, uploaded files
└── tests/                     Pest feature tests
```

## Requirements

| Tool        | Version                          | Used for                      |
|-------------|----------------------------------|-------------------------------|
| PHP         | 8.2+                             | Laravel runtime               |
| Composer    | 2.x                              | PHP dependencies              |
| Node.js     | 20+                              | Vite + Tailwind build         |
| MySQL       | 5.7+ / 8.x                       | Main database (`lagda_2026`)  |
| Laravel     | 12                               | Application framework         |
| ext-gd      | —                                | QR code image generation      |
| SQLite      | —                                | Test database (via phpunit)   |

## One command to set everything up

```bash
composer run setup
```

This runs: `composer install` → (keeps existing `.env` — warns if missing) →
`migrate` → `storage:link` → `guest_slots` seed → `npm install` → `npm run build`.

> **IMPORTANT — do NOT regenerate the app key.** Existing QR codes (vehicle +
> guest) are encrypted with the current `APP_KEY`. Copying `.env.example` or
> running `php artisan key:generate` will make every stored QR code
> undecryptable. Always reuse the original `.env` file (shared with groupmates)
> so the `APP_KEY` stays the same.

## Run the dev server

```bash
composer run dev
```

Runs concurrently: `php artisan serve` (server), `queue:listen` (mail queue),
and `npm run dev` (Vite). Visit `http://127.0.0.1:8000`.

## Configuration (`.env`)

The `.env` file holds all secrets and environment settings. Key values:

| Variable           | Purpose                                                   |
|--------------------|-----------------------------------------------------------|
| `APP_KEY`          | Encryption key — **must never change** (QRs depend on it) |
| `APP_URL`          | Base URL of the site (used to build photo/QR URLs)        |
| `DB_CONNECTION`    | `mysql` for dev, `sqlite` for tests                       |
| `DB_DATABASE`      | `lagda_2026`                                              |
| `YOLO_API_TOKEN`   | Secret token shared with the Pi kiosk + LAGDA-YOLO        |
| `MAIL_*`           | SMTP settings for credentials/notification emails         |
| `MAIL_VERIFY_DOCUMENT_NOTIFICATION_ADDRESS` | Extra inbox for new verify-document requests |

The `YOLO_API_TOKEN` is read by `config/app.php` as `app.yolo_api_token` and
enforced by the `yolo.token` middleware on every API route.

## Panels and roles

There are **three separate logins**, each with its own guard, table, and
sidebar.

| Panel   | Login URL        | Table     | What they do |
|---------|------------------|-----------|--------------|
| Student | `/login`         | `users`   | Register a vehicle, do the first-time setup (photo + department + password), generate/print their QR, view their vehicle, renew, add a second vehicle |
| Admin   | `/admin/login`   | `admins`  | Approve registrations, issue sticker numbers + QR codes, manage accounts, review records/flagged entries, assign guest slots, view captured frames, see dashboard statistics |
| Guard   | `/guard/login`   | `guards`  | Scan student/guest QR at the gate, view records and captured frames |

### Student pages

| Route               | Purpose                                                      |
|---------------------|--------------------------------------------------------------|
| `/vehicleregistration` | Public form for a NEW student (no account yet) to apply     |
| `/vehiclerenewal`   | Public + logged-in renewal form                              |
| `/first-time-setup` | First login: set password, upload photo, pick department     |
| `/dashboard`        | Student home                                                 |
| `/generate-qr`      | View/download the vehicle QR (SVG on screen, PNG for print)  |
| `/my-vehicle`       | Vehicle details + latest entry log                           |
| `/renewal`          | Sticker renewal application                                  |
| `/additional-vehicle` | Second vehicle application (max 2 vehicles per student)    |
| `/profile`          | Edit profile / password / delete account                     |

### Admin pages

| Route                 | Purpose                                                   |
|-----------------------|-----------------------------------------------------------|
| `/admin/dashboard`    | Statistics: daily entries per month, daily average, vehicle-type pie chart |
| `/admin/verify`       | Review pending registration/renewal requests (view documents, approve/reject) |
| `/admin/accounts`     | Manage student accounts (activate, deactivate, issue sticker, delete) |
| `/admin/records`      | All entry records (searchable, filterable, CSV export, edit/delete) |
| `/admin/flagged`      | Flagged entries (e.g. "Multiple Entries" in one day)      |
| `/admin/qr`           | Guest slots: assign a visitor, return to EMPTY, deactivate/reactivate, print all QRs |
| `/admin/frames`       | Captured frames from the YOLO gate camera                  |
| `/admin/update-password` | Change the admin's own password                         |

### Guard pages

| Route            | Purpose                                        |
|------------------|------------------------------------------------|
| `/guard/scan-qr` | Scan a student/guest QR and log the entry      |
| `/guard/records` | Recent entries (student or guest), searchable  |
| `/guard/frames`  | Captured frames from the gate camera           |

## QR code system

All QR codes are **encrypted** with `Crypt::encryptString()` using `APP_KEY`.

| QR type        | Plain payload              | Example                | Used by                    |
|----------------|----------------------------|------------------------|----------------------------|
| Student vehicle | `sr_code\|sticker_number` | `23-00001\|S26-001`   | Kiosk + guard scanning     |
| Guest          | `guest\|SLOT_CODE`         | `GUEST-001`            | Kiosk + guard scanning     |
| Profile        | JSON `{"sr_code": "..."}`  | `{"sr_code":"23-00001"}` | Guard web scan          |

QRs are generated with `endroid/qr-code` and stored in the database:
- **Vehicle QR** — generated on approval, stored in `vehicles.qr_code`,
  downloadable as PNG (`/vehicle/{vehicle}/qr-png`).
- **Guest QR** — 20 slots (`GUEST-001` … `GUEST-020`) seeded by
  `GuestSlotSeeder`, each with an encrypted `guest|<code>` QR stored in
  `guest_slots.qr_code`.

The guard scan (`ScanQrController::lookup`) accepts encrypted QRs plus
plain-text fallbacks in this order: encrypted → `sr_code|sticker_number` →
sticker number only → manual SR code (`sr:`) → plate number.

## Database schema (main tables)

| Table                 | Purpose                                                        |
|-----------------------|----------------------------------------------------------------|
| `users`               | Students: SR code, sticker no, department, photo, expiration, `is_active`, `setup_completed` |
| `admins`              | Admin accounts                                                 |
| `guards`              | Guard accounts                                                 |
| `vehicles`            | Registered vehicles: sticker number, plate, type, model, color, encrypted QR, `valid_until` |
| `guest_slots`         | Visitor slots: `slot_code`, `guest_name`, `status` (EMPTY / OCCUPIED / DEACTIVATED), QR |
| `registration_requests` | Applications: type (`registration`/`renewal`/`additional_vehicle`), status, uploaded documents, JSON form data |
| `entry_records`       | Permanent entry log (what the guard/admin sees in Manage Records) |
| `entry_logs`          | Real-time entry log with `source` (`qr`/`api`/`yolo`), `consumed_at` (claimed by YOLO), `client_id` (dedupe) |
| `guest_records`       | Entry log of visitors (no SR code — keyed by slot QR + name)   |
| `captured_frames`     | Violation evidence images from the YOLO camera                 |
| `admin_audit_logs`    | Trail of every admin approve/reject/delete action              |

## Entry logging sources

| Source | Where it happens                                        | Tables written                        |
|--------|---------------------------------------------------------|---------------------------------------|
| `qr`   | Guard Panel web scan                                    | `entry_records` + `entry_logs`        |
| `api`  | Raspberry Pi QR scan via `/api/verify-qr` or `/api/sync/entries` | `entry_records` + `entry_logs` |
| `yolo` | YOLO gate: compliant pass or violation                  | `entry_logs` (+ `captured_frames` for violations) |

## Public API (used by the hardware)

All endpoints are guarded by the `yolo.token` middleware (secret token from
`.env`). Every request must send a `?token=...` query param or a
`Bearer <token>` header matching `app.yolo_api_token` — otherwise `401`.

| Method | Endpoint                    | Purpose                                          |
|--------|-----------------------------|--------------------------------------------------|
| GET    | `/api/sync/health`          | Lightweight "are you online?" check (connectivity manager pings every 30 s) |
| GET    | `/api/sync/data?since=`    | Incremental download of students + vehicles + guest slots (watermark via `since`) |
| POST   | `/api/sync/entries`         | Bulk upload of pending offline scans (dedupe by `client_id`, max 500) |
| POST   | `/api/verify-qr`            | Online QR lookup (GRANTED/DENIED with student details for the LCD) |
| GET    | `/api/student/recent-scans` | "Did a student just scan?" — one scan = one vehicle pass (claims via `consumed_at`) |
| POST   | `/api/student/vehicle-log`  | Log a compliant vehicle pass                     |
| POST   | `/api/student/vehicle-violation` | Log a violation + upload evidence frame      |

### `/api/verify-qr` response

**GRANTED** — what the Pi shows on the LCD:

```json
{
  "status": "GRANTED",
  "last_name": "DELA CRUZ",
  "first_name_mi": "JUAN A.",
  "sr_code": "23-00001",
  "sticker_number": "S26-001",
  "coding_day": "Monday",
  "expiring_in_days": 240,
  "registration_status": "ACTIVE",
  "photo": "https://…/storage/student_photos/xxx.jpg"
}
```

**DENIED** — every denial has a machine-readable `reason` the Pi can parse:

```json
{ "status": "DENIED", "reason": "CODING_DAY", "message": "Vehicle is coding today." }
```

Reasons: `ACCOUNT_DEACTIVATED`, `REGISTRATION_EXPIRED`, `STICKER_EXPIRED`,
`CODING_DAY`, or a plain `message` when nothing matches.

## Offline-first behavior (how the kiosk and website talk)

1. **Pull** — the Pi calls `GET /api/sync/data?since=<watermark>`; the
   website returns only records **changed** after `since` (users, vehicles, and
   guest slots) plus a new `server_time` to use as the next watermark.
2. **Scan** — the Pi verifies QR offline against its local SQLite cache. If it
   can't, it falls back to `POST /api/verify-qr` (online).
3. **Queue** — every scan is written to the Pi's `pending_entries` table; guests
   verified offline are queued too (the website records the online ones
   itself).
4. **Push** — `POST /api/sync/entries` uploads pending entries in batches (up
   to 500). Each entry carries a `client_id`; the website dedupes on it, so
   nothing is ever double-recorded. The Pi deletes only the `accepted`
   entries from its queue.

**Why this is safe**: the Pi only *writes* entries; admins only change student
data. No conflict resolution needed. Entries are appended with their original
timestamps, so Manage Records stays chronological.

## Number coding (CodingDay)

`app/Helpers/CodingDay.php` implements the Batangas number-coding scheme used to
deny vehicles on their coding day:

| Day       | Coded sticker endings |
|-----------|------------------------|
| Monday    | 0, 9                   |
| Tuesday   | 7, 8                   |
| Wednesday | 5, 6                   |
| Thursday  | 3, 4                   |
| Friday    | 1, 2                   |
| Weekend   | none (no coding)       |

> The Pi kiosk has its own mirror of this logic (`pi-kiosk/coding_day.py`) so
> the LCD shows the correct coding day even offline. **Keep the two in sync**
> whenever the logic changes.

## Security features

- **Three separate auth guards** — students (`web`), admins (`admin`),
  guards (`guard`) each log in against their own table.
- **`yolo.token` middleware** — API endpoints reject any request without the
  correct token (401).
- **QR ownership check** — `downloadPng()` returns 403 if a student tries to
  download another student's QR.
- **Inactivity logout** — the `inactivity` middleware logs students out after
  10 minutes (warning flash at 9 minutes).
- **Audit log** — every admin approve/reject/delete is recorded in
  `admin_audit_logs`.
- **Duplicate-plate protection** — the approve flow refuses plate numbers
  already registered to another student (unique index on `vehicles.plate_number`).

## Testing

```bash
composer run test          # runs the full Pest suite
php artisan test --filter "test name"     # single test
```

- Pest (not PHPUnit classes) — `it()` / `test()` functions.
- Feature tests use `RefreshDatabase` + in-memory SQLite automatically
  (configured in `phpunit.xml`).
- Coverage includes admin flow, guard auth/flow/scan, student flow, sync API,
  vehicle log API, QR lookup API, profile, and first-time setup.

## Artisan commands

| Command                 | Purpose                                            |
|-------------------------|----------------------------------------------------|
| `php artisan admin:create` | Interactively create an admin account           |
| `php artisan migrate`   | Run migrations                                     |
| `php artisan db:seed`   | Seed admin, guard, and guest slots                 |
| `php artisan storage:link` | Link `storage/app/public` to `public/storage`   |
| `php artisan tinker`    | Interactive REPL for the app                       |

## Deployment checklist (Hostinger)

- [ ] Upload the Laravel app; `storage` symlink configured.
- [ ] `.env` with the **same `APP_KEY`** as dev (QR codes must stay decryptable).
- [ ] Set `YOLO_API_TOKEN` in `.env`; give the same value to the Pi kiosk.
- [ ] MySQL database created; run `php artisan migrate --force` then
      `php artisan db:seed --class=GuestSlotSeeder`.
- [ ] Enable HTTPS — the Laravel API should be served over TLS so the camera
      and kiosk photo features work.
- [ ] Point the Pi's `BASE_URL` (`pi-kiosk/settings.json`) at the HTTPS site URL.
- [ ] Set `APP_URL` to the production domain so photo URLs are absolute.

## Related repositories

| Project                     | Description                                    |
|-----------------------------|------------------------------------------------|
| `pi-kiosk`                  | Raspberry Pi 4 kiosk: scanner, UI, sync worker, connectivity failover |
| `LAGDA-YOLO` (bundled in pi-kiosk) | YOLOv8n vehicle detection with entry/exit line tracking |
