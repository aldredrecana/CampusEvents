# CampusEvents

**QR-based attendance monitoring for school events at PUP Calauan Campus.**

CampusEvents replaces paper attendance sheets at seminars, assemblies, and org activities. Students show a personal QR code at the entrance, staff scan it with a phone or webcam, and the system records who was present, who was late, and who was absent.

> System Integration project · BSIT 3rd Year · Polytechnic University of the Philippines, Calauan Campus

---

## Team

| Member | Role in the project                   |
| ------ | ------------------------------------- |
| _Name_ | _e.g. Backend, scanning & attendance_ |
| _Name_ | _e.g. Reports & database_             |
| _Name_ | _e.g. UI/UX & front-end_              |

---

## Features

### Students

- Register with student number, course, year level, and section
- **My QR**: a personal code that changes every 30 seconds and works only once (screenshots can't be shared)
- **Offline QR**: the phone makes the code itself with a private key, so it works with no load or Wi-Fi (after opening My QR once online)
- **School ID backup**: upload a face photo once and stick a CampusEvents QR sticker on the back of the school ID
- **My Attendance**: on-time, late, excused, and missed events
- **Excuse requests**: explain a missed event; the organizer approves or rejects it
- Dashboard with upcoming events

### Organizers

- Create, edit, and archive events (venue, schedule, grace period, optional check-out)
- Choose the audience: specific courses, year levels, or sections
- Assign gate staff for each event
- Live attendees page: expected, present, late, and absent counts
- Manual check-in by student number, with a required reason that is logged
- CSV export for Excel (handles names like "Peña" and blocks spreadsheet formula tricks)
- **Printable attendance report** with the PUP header and signature lines (Print / Save as PDF)
- Approve or reject students' excuse requests

### Gate staff

- Assigned to one event; can only scan and view attendance for it
- Scanner shows a large green/red result with a beep and vibration
- Scanning a school ID sticker shows the student's registered photo first; staff confirm or reject (failed checks are logged)

### Admins

- Everything organizers can do, for all events
- Manage users and change roles
- Import the student masterlist from the registrar (CSV)
- **Activity log**: who removed a check-in, approved an excuse, changed a role, and when
- Upload or replace student photos, and print ID QR stickers for a whole program, year, or section

---

## Tech stack

| Layer           | Technology                                                             |
| --------------- | ---------------------------------------------------------------------- |
| Backend         | Laravel (PHP), Laravel Breeze for login, role middleware               |
| Database        | Supabase PostgreSQL (SQLite for local demo and tests)                  |
| File storage    | Supabase Storage (S3-compatible) for student photos, private bucket    |
| Offline         | Service worker + Web Crypto (HMAC-SHA256) to make the QR on the phone  |
| Front-end       | Blade, Tailwind CSS (PUP maroon & gold theme), Alpine.js               |
| QR              | `qrcode` (generator) and `html5-qrcode` (scanner), both in the browser |
| Quality         | PHPUnit tests, Laravel Pint and Prettier formatters                    |
| Version control | Git and GitHub (feature branches + pull requests)                      |

---

## System architecture

```mermaid
flowchart LR
    S[Student phone<br/>My QR page] -- "fetch signed token<br/>every 30s" --> L
    G[Gate staff phone or webcam<br/>Scanner page] -- "POST scanned token" --> L
    O[Organizer / Admin<br/>browser] -- "manage events,<br/>view reports" --> L

    subgraph L[Laravel application]
        A[Auth & roles<br/>Breeze + RoleMiddleware]
        Q[QrToken<br/>sign & verify]
        C[Controllers<br/>Events, Attendance, Reports]
    end

    L <-- "SQL over SSL" --> DB[(Supabase<br/>PostgreSQL)]
    L -- "CSV with UTF-8 BOM" --> X[Excel / Google Sheets]
```

### How one check-in works

```mermaid
sequenceDiagram
    participant St as Student (My QR)
    participant Sc as Staff (Scanner)
    participant App as Laravel
    participant DB as Supabase

    St->>App: GET /my-qr/code
    App-->>St: signed token (user id + expiry + random nonce)
    Sc->>App: POST /events/{id}/scan with token
    App->>App: verify signature and expiry
    App->>DB: is scanning open? is student in the audience?
    App->>DB: was this nonce already used? (one-time use)
    App->>DB: save attendance (present or late, scanned_by, time)
    App-->>Sc: "Juan Dela Cruz checked in."
```

---

## Database (ERD)

```mermaid
erDiagram
    USERS ||--o{ EVENTS : "creates"
    USERS ||--o{ ATTENDANCES : "attends"
    EVENTS ||--o{ ATTENDANCES : "has"
    USERS ||--o{ ATTENDANCES : "scans (scanned_by)"
    EVENTS ||--o{ EVENT_STAFF : "has gate staff"
    USERS ||--o{ EVENT_STAFF : "assigned as staff"
    EVENTS ||--o{ EXCUSE_REQUESTS : "has"
    USERS ||--o{ EXCUSE_REQUESTS : "sends"
    USERS ||--o{ ACTIVITY_LOGS : "does"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "API tokens"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "student | organizer | admin"
        string student_number UK
        string course
        int year_level
        string section
        string qr_token UK
        text qr_secret "encrypted, for the offline QR"
        string photo_path "file in Supabase Storage"
        datetime email_verified_at
    }

    EVENTS {
        bigint id PK
        string title
        text description
        string venue
        datetime starts_at
        datetime ends_at
        bigint created_by FK
        json target_courses
        json target_year_levels
        json target_sections
        boolean requires_checkout
        int grace_minutes
        datetime deleted_at "archived"
    }

    ATTENDANCES {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        datetime checked_in_at
        datetime checked_out_at
        string status "present | late"
        bigint scanned_by FK
        string source "qr | manual"
        text note
    }

    EVENT_STAFF {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
    }

        EXCUSE_REQUESTS {
        bigint id PK
        bigint event_id FK
        bigint user_id FK
        text reason
        string status "pending | approved | rejected"
        bigint reviewed_by FK
        datetime reviewed_at
        string review_note
    }

    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK "who did it"
        string action "e.g. checkin.removed"
        bigint event_id FK
        bigint target_user_id FK
        string description
        json details "reason, old/new values"
        datetime created_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id "user"
        string name "device name"
        string token "SHA-256 hash"
        datetime expires_at
    }
```

`attendances` has a unique index on `(event_id, user_id)`, so a student can only have one record per event. Events are archived (soft deleted) instead of deleted, so attendance records are never lost.

---

## Setup (Windows, PowerShell)

Requirements: PHP 8.3+, Composer, Node.js 20+, Git.

```powershell
git clone https://github.com/aldredrecana/CampusEvents.git
cd CampusEvents
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Open `.env` and fill in the Supabase connection (ask a team member privately for the password; it is never committed):

```
DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-northeast-1.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.<project-ref>
DB_PASSWORD=<ask the team>
APP_TIMEZONE=Asia/Manila
QR_TTL_SECONDS=45
```

Then:

```powershell
php artisan migrate
php artisan db:seed      # optional: demo accounts and events
npm run dev              # terminal 1
php artisan serve        # terminal 2
```

Open http://localhost:8000

### Demo accounts (after `db:seed`)

Each role has its own login page:

| Role                      | Login page         | Email               | Password |
| ------------------------- | ------------------ | ------------------- | -------- |
| Admin                     | `/admin/login`     | admin@demo.test     | password |
| Organizer                 | `/organizer/login` | organizer@demo.test | password |
| Student (also gate staff) | `/login`           | student1@demo.test  | password |

---

## Offline demo mode (no Supabase needed)

Use this if the internet or Supabase is down during a presentation. It uses a local SQLite file and does not touch the real database.

```powershell
New-Item database\database.sqlite -ItemType File -Force
php artisan migrate:fresh --seed --env=demo --force
php artisan serve --env=demo
```

`--env=demo` makes Laravel read `.env.demo` instead of `.env`.

---

## REST API

Other systems (a mobile app, a scanner device, the registrar's system) can use CampusEvents through a JSON API.
It follows exactly the same rules as the website: the same visibility, permissions (`EventPolicy`), and check-in logic (`CheckInService`).

**Login:** tokens from [Laravel Sanctum](https://laravel.com/docs/sanctum). Send the token on every request:

```
Authorization: Bearer <token>
Accept: application/json
```

| Method | Address                             | Who can use it               | What it does                                                                          |
| ------ | ----------------------------------- | ---------------------------- | ------------------------------------------------------------------------------------- |
| POST   | `/api/login`                        | anyone                       | Email or student number + password → token (expires after 7 days)                     |
| GET    | `/api/me`                           | logged in                    | The account of this token                                                             |
| POST   | `/api/logout`                       | logged in                    | Deletes this token                                                                    |
| GET    | `/api/events`                       | logged in                    | Events this user can see (`?status=upcoming`, `live`, `ended`)                        |
| GET    | `/api/events/{id}`                  | logged in                    | One event, with check-in and late times                                               |
| GET    | `/api/events/{id}/attendance`       | organizer, admin, gate staff | Every expected student with On time / Late / Excused / Absent                         |
| POST   | `/api/events/{id}/scan`             | organizer, admin, gate staff | Record a student's QR code (same one-time rule as the website)                        |
| POST   | `/api/events/{id}/id-check/confirm` | organizer, admin, gate staff | Confirm an ID sticker after checking the photo (the scan answer had `"verify": true`) |

Errors: `401` no or expired token, `403` not allowed, `404` not found, `422` invalid input or QR code, `429` too many requests.

**Try it:** import `docs/CampusEvents.postman_collection.json` into Postman and run **1. Log in** first (it saves the token for the other requests).

PowerShell example:

```powershell
$login = Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/login -Body @{ login = 'organizer@demo.test'; password = 'password' }
Invoke-RestMethod -Uri http://127.0.0.1:8000/api/events -Headers @{ Authorization = "Bearer $($login.token)"; Accept = 'application/json' }
```

---

## Student photos (Supabase Storage)

Photos are saved in a **private** Supabase Storage bucket, because Railway deletes uploaded files on every redeploy.

1. Supabase → **Storage** → **New bucket** `student-photos` (Public: **off**)
2. Storage → **Settings** → enable the **S3 connection** and create an **access key**
3. Add these variables to Railway (and to `.env` if you test uploads on your laptop):

```
PHOTO_DISK=supabase
SUPABASE_S3_KEY=...
SUPABASE_S3_SECRET=...
SUPABASE_S3_ENDPOINT=https://<project>.storage.supabase.co/storage/v1/s3
SUPABASE_S3_REGION=ap-southeast-1
SUPABASE_S3_BUCKET=student-photos
```

Photos are shrunk in the browser (max 800 px) before upload, so big phone photos work too. Only the student, organizers, admins, and gate staff can see a photo.

> Never change `APP_KEY` on Railway: it encrypts the offline QR keys and signs the ID stickers.

---

## Tests and formatting

```powershell
php artisan test          # all tests
npm run format            # format PHP (Pint) + Blade/JS/CSS (Prettier)
npm run format:check      # check only
```

## Team workflow

1. Never push directly to `main`.
2. Create a branch: `git checkout -b feature/short-name`
3. Run `npm run format` and `php artisan test` before committing.
4. Push the branch and open a Pull Request. Another member reviews before merging.

---

## Future integration

- Mobile scanner app that uses the REST API
- Offline scanner that saves scans on the device and uploads them later
- Email or SMS reminders through an email/SMS API service (Railway's free plan blocks direct email sending)
- Single sign-on with PUP student accounts
