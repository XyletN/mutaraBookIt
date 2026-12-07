<div align="center">

# MutaraBookIt!

### Smart classroom operations, minus the chaos.

Book rooms, form student groups, scan in with QR, and see occupancy update live - one calm, connected campus platform.

[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vue.js&logoColor=white)](https://vuejs.org/)
[![Inertia](https://img.shields.io/badge/Inertia-3-9553E9)](https://inertiajs.com/)
[![TypeScript](https://img.shields.io/badge/TypeScript-6-3178C6?logo=typescript&logoColor=white)](https://www.typescriptlang.org/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Tests](https://img.shields.io/badge/tests-75_passing-brightgreen)](#testing)
[![License](https://img.shields.io/badge/license-MIT-blue)](#license)

</div>

---

## The campus room problem

Every campus has the same quiet chaos:

- A lecturer needs a room, so they ask three group chats.
- A student group needs a lab, so they book the same room twice.
- A class is cancelled, but nobody updates the schedule.
- A room sits empty while another class is overcrowded.
- The admin team becomes a human switchboard for every request.

MutaraBookIt! replaces that with one shared source of truth. Rooms, schedules, group requests, check-ins, occupancy, and campus announcements all live in the same place - with rules that are visible, fair, and enforced by the system.

No demo accounts. No seeded sample bookings. The repository ships clean and ready for a real campus deployment.

---

## One platform, three perspectives

| Role | What they get |
| --- | --- |
| **Lecturer** | Book a room directly, see the schedule, check in with a QR scan, cancel when plans change, and receive reminders. |
| **Student** | Form a group request with classmates, watch it confirm automatically, withdraw before the deadline, and get notified when it expires or succeeds. |
| **Administrator** | Manage rooms, people, academic data, bookings, group requests, special events, IoT devices, audit logs, and campus-wide settings. |
| **Public visitor** | Browse the room directory, daily schedule, room details, and live occupancy display without signing in. |

---

## What MutaraBookIt! does

### Book a room without the back-and-forth

Lecturers choose a room, course, date, and time. MutaraBookIt! checks conflicts, opening hours, and booking limits before confirming. The booking appears immediately on the lecturer dashboard and the campus schedule.

### Book together, confirm together

Students do not need to coordinate outside the system. A student creates a group request, classmates join from the same class, and the room confirms automatically when the group reaches the required threshold. Pending requests never block the room, so empty rooms stay available while groups form.

### Check in with a scan

Each room has a QR code. At class time, the assigned lecturer scans it to check in. The system accepts the scan only inside the check-in window and only for the correct booking and room. If nobody checks in, the booking becomes a no-show and the room is released.

### See the campus in real time

The public live display shows which rooms are empty, scheduled, or in use. It refreshes automatically and combines confirmed bookings, lecturer check-ins, and trusted IoT occupancy readings into one clear view.

### Run the campus from one place

Administrators get a complete operations workspace: rooms and QR codes, users and roles, study programs and classes, courses and academic years, bookings, group requests, special events, IoT devices, audit logs, and settings.

---

## Core modules

| Module | What it handles |
| --- | --- |
| **Room directory** | Rooms, buildings, floors, capacity, facilities, status, and public room pages. |
| **Booking engine** | Lecturer bookings, conflict detection, operating hours, duration limits, cancellation, and completion. |
| **Group requests** | Student-led requests, class membership, confirmation threshold, deadline, withdraw, and automatic expiry. |
| **QR check-in** | Per-room QR codes, lecturer-only check-in, time windows, and no-show handling. |
| **Live occupancy** | Room status snapshots, public live display, and optional IoT sensor readings. |
| **Special events** | Campus events that reserve rooms outside the normal class flow. |
| **Academic structure** | Study programs, classes, courses, and academic years. |
| **People and roles** | Students, lecturers, administrators, profiles, account status, and campus e-mail rules. |
| **Notifications** | In-app alerts for confirmations, expiries, reminders, cancellations, and check-in events. |
| **Audit trail** | A record of administrative actions, booking decisions, and IoT events. |
| **Settings and branding** | Campus name, logo, tagline, public copy, e-mail domains, booking rules, and IoT behaviour. |
| **IoT registry** | Device identities, room assignment, tokens, heartbeats, and occupancy logs. |

---

## How booking works

### Student group booking

```mermaid
flowchart TD
    A[Student chooses room, course, and time] --> B[Group request created]
    B --> C{Enough classmates joined<br/>before the deadline?}
    C -- No --> D[Request expires]
    C -- Yes --> E[Booking confirmed automatically]
    E --> F[Lecturer checks in with room QR]
    F --> G[Room marked in use]
```

### Lecturer check-in

```mermaid
sequenceDiagram
    participant L as Lecturer
    participant M as MutaraBookIt!
    participant Q as Room QR

    L->>M: Opens the booking
    M-->>L: Shows the check-in window
    L->>Q: Scans the room QR
    Q->>M: Validates token and booking
    M-->>L: Check-in accepted
    M-->>Q: Room marked as in use
```

### Behind the scenes

A background lifecycle runs every minute and keeps the campus state honest:

- Expire group requests that missed the deadline
- Release bookings that became no-shows
- Complete bookings whose time has ended
- Send reminders before class
- Synchronize room statuses

---

## Rules that keep rooms fair

| Rule | Default |
| --- | --- |
| Student group confirmation threshold | 3 students |
| Group request deadline | 30 minutes before start |
| Check-in window | 15 minutes before to 10 minutes after start |
| No-show timeout | 10 minutes after start |
| Maximum booking length | 6 hours |
| Operating hours | 06:00 to 22:00 |
| Reminder lead time | 30 minutes |
| IoT occupancy trust window | 10 minutes |

Every rule is configurable from **Admin > Settings**. The server enforces them consistently, so the interface can explain the policy but cannot be tricked into breaking it.

---

## The public face of the campus

MutaraBookIt! is not only an admin tool. It also gives the campus a clean public experience:

- **Home page** - a live snapshot of available, scheduled, and occupied rooms.
- **Daily schedule** - every room and booking for the day in one view.
- **Live display** - a large-format monitor for lobbies, corridors, or student centres.
- **Room pages** - location, capacity, facilities, and current availability.
- **QR landing pages** - a scan takes the lecturer straight to the right room flow.
- **Campus identity** - the institution name, logo, tagline, and public copy are editable without touching code.

---

## Designed for trust

- Role-based access on every protected route
- Policies for bookings and group requests
- Verified campus e-mail addresses
- Active-account checks before access
- Server-side enforcement of every booking rule
- Throttled authentication, verification, status, and IoT endpoints
- Hashed per-device IoT tokens
- Audit logs for sensitive actions
- Timezone-aware scheduling and displays

---

## A day with MutaraBookIt!

| Time | What happens |
| --- | --- |
| **07:30** | A lecturer opens the dashboard and books a laboratory for the 09:00 class. The room is confirmed instantly. |
| **08:10** | Three students from the same class submit identical group requests for a study room. The request confirms automatically at the threshold. |
| **08:45** | The lecturer scans the room QR. Check-in opens 15 minutes before class, so the scan is accepted. |
| **09:00** | The live display shows the room as in use. A student in the corridor sees which rooms are still free. |
| **09:15** | A different booking has no check-in. The lifecycle marks it as a no-show and releases the room. |
| **12:00** | An administrator creates a special event and reserves the hall for the afternoon. |
| **17:30** | The audit log records every administrative change made during the day. |

---

## Built to fit a real campus

- **Configurable identity** - institution name, short name, tagline, logo, and public copy.
- **Configurable access** - allowed student and lecturer e-mail domains.
- **Configurable policy** - thresholds, deadlines, check-in windows, no-show timeouts, operating hours, and booking limits.
- **Clean installation** - the production seeder creates settings and an optional bootstrap administrator, not fake users or bookings.
- **Responsive by default** - works on desktops, tablets, phones, and lobby displays.
- **Timezone-aware** - defaults to `Asia/Makassar` and can be changed per deployment.
- **Database-flexible** - SQLite for a quick start; MySQL or PostgreSQL for production.
- **Optional integrations** - IoT occupancy sensors and broadcasting can be enabled when the campus is ready.

---

## Tech at a glance

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.3+, Laravel 13 |
| Frontend | Vue 3.5, Inertia 3, TypeScript 6 |
| Styling | Tailwind CSS 4, Lucide icons |
| Build | Vite 8 |
| Database | SQLite by default; MySQL and PostgreSQL supported |
| Testing | PHPUnit 12, Vue TSC, Laravel Pint |

---

## Run it locally

```bash
git clone https://github.com/your-org/mutaraBookIt.git
cd mutaraBookIt

composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Set the first administrator in `.env`:

```dotenv
MUTARABOOKIT_ADMIN_NAME="Campus Administrator"
MUTARABOOKIT_ADMIN_EMAIL=admin@yourcampus.ac.id
MUTARABOOKIT_ADMIN_PASSWORD="use-a-strong-password"
```

Then finish the install:

```bash
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Open **http://localhost:8000**. The seeder creates the bootstrap administrator and initial settings only. If the admin variables are empty, it skips administrator creation - set them and run `php artisan db:seed` when you are ready.

For day-to-day development:

```bash
composer run dev
```

---

## Testing

```bash
php artisan test --compact
npx vue-tsc --noEmit
vendor/bin/pint
npm run build
```

The suite covers public pages, authorization, admin management, lecturer bookings, student group booking, notifications, lifecycle behaviour, room status, and the IoT API.

---

## Contributing

1. Fork the repository.
2. Create a feature branch: `git checkout -b feature/your-feature`.
3. Make your changes and add tests where behaviour changes.
4. Run the quality gate:
   ```bash
   php artisan test --compact
   npx vue-tsc --noEmit
   vendor/bin/pint
   npm run build
   ```
5. Open a pull request with a clear description and screenshots for UI changes.

---

## License

Released under the **MIT License**.

---

<div align="center">

**MutaraBookIt!** - because a room should never be a group-chat mystery.

</div>
