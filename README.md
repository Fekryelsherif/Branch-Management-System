# Branch Management System API

[![Tests](https://github.com/Fekryelsherif/Branch-Management-System/actions/workflows/tests.yml/badge.svg?branch=main)](https://github.com/Fekryelsherif/Branch-Management-System/actions/workflows/tests.yml)

[Swagger](https://branch-management-system.dockhosting.cloud/api/documentation) · [CI](https://github.com/Fekryelsherif/Branch-Management-System/actions/workflows/tests.yml)

A Laravel REST API for running a multi-branch, service-based sales organization. It models the full management hierarchy — owner, region (area) managers, branch managers, and employees — and connects day-to-day selling to structured performance management: employees record sales of services to clients, and each sale advances the employee's progress against assigned **targets** and time-boxed **challenges**, calculates **commissions**, and feeds role-specific dashboards with CSV/PDF reporting.

The system also covers the surrounding operations of a branch network: clients and their subscribed services, employee notes to managers, loan (salary advance) requests with approval workflow, and database notifications for the events that matter to each role.

> This is a backend API project. There is no bundled frontend beyond Laravel's default welcome page; the API is designed to be consumed by a separate web or mobile client.

## Live Interactive Demo

- **Live API:** https://branch-management-system.dockhosting.cloud
- **Swagger UI (136 operations):** https://branch-management-system.dockhosting.cloud/api/documentation

This is a fully interactive sandbox with seeded demo data — log in with any
account below and try the real workflows (record sales, manage targets and
challenges, approve loans, export reports). All demo accounts share the
password `Demo@Branch2026!`:

| Role | Email |
| --- | --- |
| Owner | `owner@branch.test` |
| Region manager | `region@branch.test` |
| Branch manager | `manager@branch.test` |
| Employee | `employee@branch.test` |

These are public demo credentials for the sandbox only. The demo runs on
DockHosting's free plan with a TiDB Cloud (MySQL-compatible) database, so
the first request after an idle period may take a few seconds.

## Highlights

- **Four-level organization hierarchy** — owner → region managers → branch managers → employees, with regions, cities, and branches as first-class entities.
- **Targets with per-service quotas** — managers assign targets broken down by service and quantity per employee; progress is recalculated from real sales.
- **Challenges (gamified incentives)** — branch managers create time-boxed challenges with rewards, add participants, and employees accept/respond; progress tracks automatically.
- **Sales tied to performance** — every sale is recorded against a target or a challenge (`source_type` / `source_id`), validated so employees cannot sell beyond their assigned quota for a service, and wrapped in a database transaction.
- **Commission engine** — per-service commission rates, with an employee-specific rate taking precedence over the default rate; commission is calculated per sale item and accumulated on the employee.
- **Role-scoped dashboards** — separate overview/performance/sales dashboards for employees, branch managers, region managers, and the owner.
- **CSV & PDF exports** — sales, employee, branch, region, and owner-level reports exportable as streamed CSV or generated PDF (Dompdf).
- **Operational workflows** — client management with client–service subscriptions, employee notes with manager review, and loan requests with approve/reject flow.
- **Database notifications** — notifications for target/challenge assignment, progress, and completion, new sales, notes, and loan status changes, with unread counts and mark-as-read endpoints.
- **Token authentication** — Laravel Sanctum personal access tokens. Public registration creates employees only; privileged roles are created by their superior.

## How It Works

1. **Structure setup** — The owner creates regions and region managers; region managers manage branch managers; branches belong to a city and a region and are assigned a branch manager.
2. **Team setup** — Branch managers create and manage the employees in their branch. Services (with base prices) and commission rates are configured per service, optionally per employee.
3. **Performance setup** — Branch managers create targets and challenges for a date range, broken down into per-service quantities, and assign employees as participants. Region managers can also create region-level targets. Employees can respond to challenges they are invited to.
4. **Selling** — An employee records a sale for a client, choosing whether it counts toward a target or a challenge and listing the services and quantities sold. The API validates participation and remaining quota, computes the sale total and commission from service base prices and commission rates, stores the sale items, updates the participant's sold quantities and progress percentage, and accumulates the employee's commission — all inside one transaction, so a failure rolls everything back.
5. **Tracking & reporting** — Progress and status (`pending` → `in_progress`/`accepted` → `completed`) update as sales come in. Each role sees its own dashboard, and reports can be exported to CSV or PDF at employee, branch, region, and owner level.
6. **Day-to-day operations** — Employees manage their clients and client–service subscriptions, send notes to their branch manager (who can mark them reviewed), and request loans that the branch manager approves or rejects. Relevant actions generate database notifications for the other party.

## Modules

| Module | Description |
| --- | --- |
| Organization | Regions, cities, branches, and the owner / region-manager / branch-manager / employee hierarchy |
| Employees & profiles | Employee management by branch managers; self-service profile endpoints |
| Clients & services | Client CRUD, service catalog, and client–service subscription management |
| Sales | Multi-item service sales linked to a target or challenge, with quota validation and commission calculation |
| Targets | Branch and region targets with per-service quotas, participants, progress tracking, and target recreation |
| Challenges | Time-boxed incentive challenges with rewards, participants, employee responses, and progress/overview endpoints |
| Commissions | Per-service commission rates with optional employee-specific overrides |
| Notes | Employee-to-manager notes with review workflow |
| Loans | Employee loan requests with manager approve/reject |
| Notifications | Database notifications with unread list/count and mark-as-read |
| Dashboards & reports | Role-specific dashboards plus CSV/PDF exports at every level |

## Architecture

The application follows a conventional Laravel layered structure:

```text
routes/api.php                  API route definitions, grouped by role
app/Http/Controllers/Api/       Controllers, organized by audience
  ├── Owner/                    Region & region-manager management, owner dashboard
  ├── AreaManager/              Branch-manager management, region targets & stats
  ├── BranchManager/            Employees, targets, challenges, branch dashboard
  ├── Employee/                 Clients, loans, notes, employee dashboard
  └── ...                       Auth, sales, commissions, notifications, profile
app/Http/Middleware/            Role middleware (owner, region-manager,
                                branch-manager, employee) + branch access check
app/Models/                     Eloquent models and relationships
app/Services/                   TargetService & ChallengeService — progress
                                processing for sales against targets/challenges
app/Events/ + app/Listeners/    SaleCreated event and its progress listener
app/Notifications/              Database notification classes per domain event
database/migrations/            Schema for the full domain
database/seeders/               Seeders for cities, services, users, and a
                                full-system demo dataset
```

Key design points:

- **Single `users` table with a `type` discriminator** (`owner`, region manager, branch manager, `employee`), plus `branch_id`, `branch_manager_id`, and `region_id` links that encode the reporting hierarchy.
- **Participant-service pivot models** (`TargetParticipantService`, `ChallengeParticipantService`) store each employee's per-service quota (`target_quantity`) and `sold` count, which is what makes progress calculation and quota enforcement precise.
- **Transactional sale creation** — sale, sale items, quota updates, progress recalculation, and commission accumulation commit or roll back together.
- **Authorization in two layers** — role middleware on route groups, plus ownership/branch checks inside controllers (for example, employees only see their own sales; branch managers only see their branch's).
- **Exports without extra dependencies** — CSV via streamed responses, PDF via Dompdf.

## Tech Stack

| Layer | Technology |
| --- | --- |
| Language | PHP `^8.3` |
| Framework | Laravel `^13.0` |
| Authentication | Laravel Sanctum `^4.0` (personal access tokens) |
| API docs | L5-Swagger `^12.0` (OpenAPI, 136 operations) |
| Database | MySQL (default connection in `.env.example`) |
| PDF generation | barryvdh/laravel-dompdf `^3.1` |
| HTTP client | Guzzle `^7.2` |
| Frontend tooling | Vite `^5.0`, Axios `^1.6` (default Laravel setup; no custom frontend) |
| Testing | PHPUnit `^12.0` |
| Dev tools | Laravel Pint, Laravel Sail, Faker, Mockery |

No external services are required to run the API: cache, session, and queue default to the `file`/`sync` drivers, broadcasting defaults to `log`, and notifications are stored in the database. Redis, Pusher, mail, and S3 settings exist in `.env.example` as Laravel defaults but are not required by the application's features.

## Getting Started

### Prerequisites

- PHP 8.3 or higher with the extensions Laravel 13 requires
- Composer
- MySQL (or another database supported by Laravel, configured in `.env`)

### Installation

```bash
git clone https://github.com/Fekryelsherif/Branch-Management-System.git
cd Branch-Management-System

composer install

cp .env.example .env
php artisan key:generate
```

Configure your database connection in `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=branch_management
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
```

Then run the migrations and seeders:

```bash
php artisan migrate --seed
php artisan serve
```

The API will be available at `http://localhost:8000/api`.

> **Note on seed data:** `DatabaseSeeder` runs `AdminSeeder` (private owner, only when `ADMIN_EMAIL`/`ADMIN_PASSWORD` are set in the environment) and `DemoSeeder` (rich, idempotent demo data for every role, only when `DEMO_USER_PASSWORD` is set). No credentials are hardcoded in seeders.

## Authentication

Authentication uses **Laravel Sanctum** bearer tokens:

1. `POST /api/register` — public registration; always creates an **employee** account (any client-supplied role is ignored). Owners create region managers, region managers create branch managers, and branch managers create employees through their management endpoints.
2. `POST /api/login` — log in with email and password; returns the user and a fresh token.
3. Send the token on protected requests:

```http
Authorization: Bearer <token>
Accept: application/json
```

4. `POST /api/logout` — revokes the current access token.

Password reset endpoints are not currently enabled.

## Main Endpoints

All routes are prefixed with `/api` and, except for register/login, require a Sanctum token. The list below covers the main surface; see `routes/api.php` for the complete set.

### Auth & profile

| Method | Endpoint | Description |
| --- | --- | --- |
| POST | `/register` | Register a user |
| POST | `/login` | Log in, receive token |
| POST | `/logout` | Log out, revoke tokens |
| GET / PUT / DELETE | `/profile` | View, update, or delete own profile |

### Employee

| Method | Endpoint | Description |
| --- | --- | --- |
| GET / POST | `/employee/clients` | List / create clients |
| GET / PUT / DELETE | `/employee/clients/{id}` | View / update / delete a client |
| GET / POST | `/employee/ClientsServices`, `/employee/storeClientsServices` | List / attach client–service subscriptions |
| GET | `/employee/services` | List services |
| POST | `/employee/sales` | Record a sale (against a target or challenge) |
| GET | `/employee/my-targets` | My assigned targets |
| GET | `/employee/challenges` | My challenges |
| POST | `/employee/challenges/{challengeId}/respond` | Respond to a challenge invitation |
| GET | `/employee/dashboard/overview` | Employee dashboard overview |
| GET | `/employee/dashboard/performance` | Performance details |
| GET | `/employee/dashboard/export/csv` · `/pdf` | Export dashboard report |

### Sales, notes, loans, notifications

| Method | Endpoint | Description |
| --- | --- | --- |
| GET | `/sales` | Sales visible to the current user (own, or branch-wide for managers) |
| GET / PUT / DELETE | `/sales/{id}` | View / update / delete a sale |
| GET | `/sales/export/csv` · `/sales/export/pdf` | Export sales report |
| POST / GET | `/notes`, `/my-notes` | Create notes; list own notes |
| PUT | `/notes/{id}/review` | Mark a note as reviewed |
| POST / GET | `/loans`, `/my-loans` | Request a loan; list own loans |
| PUT | `/loans/{id}/approve` · `/loans/{id}/reject` | Approve / reject a loan request |
| GET | `/notifications`, `/notifications/unread` | List notifications / unread only |
| POST | `/notifications/{id}/read`, `/notifications/mark-all-read` | Mark notification(s) as read |

### Branch manager

| Method | Endpoint | Description |
| --- | --- | --- |
| GET / POST | `/branch-manager/employees` | List / create employees |
| GET / PUT / DELETE | `/branch-manager/employees/{id}` | View / update / delete an employee |
| GET / POST | `/branch-manager/targets` | List / create targets |
| GET / PUT / DELETE | `/branch-manager/targets/{id}` | View / update / delete a target |
| GET / POST | `/branch-manager/challenges` | List / create challenges |
| POST / DELETE | `/branch-manager/challenges/{id}/participants[/{employeeId}]` | Add / remove participants |
| GET | `/branch-manager/challenges/{id}/progress` | Challenge progress |
| GET / POST | `/branch-manager/service-commissions` | List / create commission rates |
| GET | `/branch-manager/dashboard/summary` | Branch dashboard summary |
| GET | `/branch-manager/dashboard/export/csv` · `/pdf` | Export branch report |

### Region manager & owner

| Method | Endpoint | Description |
| --- | --- | --- |
| GET / POST | `/branch-managers` | List / create branch managers |
| GET / POST | `/area-manager/region-targets` | List / create region targets |
| GET | `/region/stats/branches` | Branch statistics for the region |
| GET | `/region/stats/export/csv` · `/pdf` | Export region report |
| GET / POST | `/owner/region-managers` | List / create region managers |
| GET / POST | `/owner/regions` | List / create regions |
| GET | `/branches`, `/cities` | List branches / cities |
| GET | `/owner/branches-summary` | All-branches summary for the owner |
| GET | `/owner/branches-summary/csv` · `/pdf` | Export owner report |

## Testing

Feature tests cover authentication for every role, privilege-escalation
prevention, role/branch isolation, and the sale flow with exact expected
numbers (totals, commission, target/challenge progress, rollback when a sale
exceeds the assigned quota, and progress restoration on sale deletion).
Tests run on in-memory SQLite:

```bash
php artisan test
```

## API Documentation

Swagger UI is available at `/api/documentation` and the OpenAPI JSON at
`/docs?api-docs.json` (136 operations). Regenerate with:

```bash
php artisan l5-swagger:generate
```

## Deployment

The live demo above runs on DockHosting's free plan from the included
single-container `Dockerfile` (Nginx + PHP-FPM on port 8080), backed by a
TiDB Cloud database. Migrations run at container startup; seeding is
controlled by `AUTORUN_LARAVEL_MIGRATION_SEED`. Secrets and the deployment
domain are provided through environment variables only — see `.env.example`.

## Current Limitations

- API-only: no frontend client is included.
- Password reset flow is not enabled.
- A few legacy endpoint names remain for compatibility.
- The live demo runs on free-tier hosting, so it may sleep when idle and the first request can be slow.

## Roadmap

- [x] Feature tests for the sales → target/challenge progress flow, commissions, and role authorization
- [ ] Password reset via email
- [ ] API Resources for consistent response shaping and pagination on list endpoints
- [x] Remove duplicated route definitions and apply role middleware per route group
- [x] OpenAPI/Swagger documentation
- [x] Live deployment with an interactive demo sandbox
- [ ] Queued report generation and notification delivery for larger datasets
- [ ] Admin/employee web or mobile client

## Author

**Ahmed Fekry** — Backend Developer (PHP / Laravel)

- GitHub: [github.com/Fekryelsherif](https://github.com/Fekryelsherif)
- LinkedIn: [linkedin.com/in/ahmed-fekry-7b862a217](https://www.linkedin.com/in/ahmed-fekry-7b862a217)
