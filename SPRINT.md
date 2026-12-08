# Siagatara — Sprint Plan & Session Handoff

Authoritative sprint roadmap for building **Siagatara** within a **3–5 day** deadline, derived from `PRD.md`, `BLUEPRINT.md`, `DESIGN.md`, and `siagatara-ui.figcraft`.

> **Workflow rule:** Execute **one sprint at a time** → run all verification commands & Pest tests → commit cleanly → wait for user approval before starting the next sprint.

---

## Status Tracker

| Phase | Target Day | Status | Commit |
| :--- | :--- | :--- | :--- |
| Project Initialization | Day 0 | Done | `3a3a3ea` |
| Sprint 1 — Data Foundation, Sync Engine & Public Read APIs | Day 1 | Done | `ff0561f` |
| Sprint 2 — Design System Shell & Public Monitoring Portal | Day 2 | Done | `66b8a1a` |
| Sprint 3 — Multi-Role Non-CRUD Workflows | Day 3 | Done | `ce69e69` |
| Sprint 4 — Complete REST API v1, Admin Analytics & Management | Day 4 | Done | `b665778` |
| **Sprint 5 — VPS Docker Packaging, Production Hardening & Verification** | Day 5 | **Done (Ready to commit on `main`)** | — |

---

## Completed Baseline (`3a3a3ea`)

Already installed and configured — do **not** redo:

- Laravel 12 (PHP 8.2), MySQL connected (`APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, `CACHE_STORE=database`, `SESSION_DRIVER=database`).
- Laravel Breeze (Blade), Laravel Sanctum (`HasApiTokens` on `User`), `dedoc/scramble` (`api_path => 'api/v1'`, BMKG description in `config/scramble.php`), Pest v3.
- Tailwind CSS v4 + `@tailwindcss/forms`, Alpine.js, Leaflet, Chart.js wired in `resources/css/app.css` and `resources/js/app.js`.
- `bootstrap/app.php`: `trustProxies(at: '*')` enabled.
- `AppServiceProvider`: `Gate::define('viewApiDocs', fn (?User $user) => true);` enabled.
- `config/database.php`: `MYSQL_ATTR_SSL_CA` already wired for TiDB TLS.
- Base migrations already ran: `users`, `cache`, `jobs`, `personal_access_tokens`.

---

## Agreed Engineering & Product Decisions

Keep these decisions consistent across every sprint:

1. **5-day cadence & optional bonus:** Build core MVP across Sprints 1–4, reserve Sprint 5 for Docker/Render/TiDB deploy, E2E verification, and buffer. Admin **CSV Export** is strictly optional (build only if Sprint 4 finishes early).
2. **UI fidelity:** Strictly enforce `DESIGN.md` ("Buletin Klimatologi Nusantara" color tokens, 600 font-weight ceiling, `JetBrains Mono` strictly for numeric telemetry & machine IDs, no uppercase eyebrows, flat-by-default elevation, circular `999px` BMKG seismic markers vs rounded-square `4px` Citizen Indigo markers) and cross-check `siagatara-ui.figcraft` on the 6 main screens + 2 mobile views.
3. **Non-negotiable constraints:** 100% Bahasa Indonesia UI; mandatory BMKG attribution in every page footer (`Shell/FooterBMKG`) and `/docs/api`; **no photo/file uploads** on citizen reports; **never hotlink** BMKG `.mmi.jpg` shakemap images; Rp 0 hosting (Render Free Docker + TiDB Cloud Starter).
4. **BMKG resilience & smart-cache auto-sync:**
   - All outbound BMKG calls use `Http::timeout(8)->retry(2, 300)`.
   - Guarded lazy auto-sync on stale TTL (**10 minutes** for earthquakes & nowcast; **2 hours** for `adm4` weather) protected by a short cache lock to prevent thundering herd, with silent fallback to cached MySQL rows on upstream failure.
   - Every sync attempt (manual, Artisan, or system lazy sync) writes an audit row to `sync_logs`.
   - Public `GET /api/v1/weather/{adm4}` caches in Laravel's existing MySQL `cache` table (`CACHE_STORE=database`) with a 2-hour fresh key plus a long-lived stale fallback copy.
5. **BMKG parsing & lifecycle rules:**
   - **Earthquakes (`autogempa`, `gempaterkini`, `gempadirasakan`):** Deduplicate on `event_hash`. Sync in order `terkini` → `dirasakan` → `auto` while preserving non-null `potential` and `felt_mmi` so the latest `autogempa` owns `source_type = auto`.
   - **Nowcast RSS (`https://www.bmkg.go.id/alerts/nowcast/id`):** Parse via `simplexml_load_string()`. On a **successful** sync, upsert live items with `is_active = true` and flip older DB rows absent from the live feed to `is_active = false`. On fetch failure, leave existing `is_active` flags untouched.
   - **Region proxy (`wilayah.id`):** Proxy all 4 levels via `RegionProxyController` with 24-hour cache.
6. **Schema refinements beyond base PRD:**
   - Add lightweight `popular_locations` lookup table for 12–15 verified Indonesian `adm4` shortcuts (keeps the 6 core PRD tables intact).
   - Make `watched_locations.latitude` and `longitude` **nullable** — auto-populated from BMKG `prakiraan-cuaca` (or `popular_locations`) on creation, and backfilled on `"Sync Now"` if BMKG is temporarily unreachable at creation time.
7. **Demo seeding (`DatabaseSeeder`):**
   - Admin: `admin@siagatara.id` / `password` (`role = admin`).
   - Demo User: `warga@siagatara.id` / `password` (`role = user`).
   - 12–15 verified `popular_locations` across Sumatra, Java, Bali, Kalimantan, Sulawesi, Maluku/Papua with valid `adm4` codes and `lat`/`lon`.
   - 2–3 demo `watched_locations` for `warga@siagatara.id`.
   - 6 realistic Indonesian `citizen_reports` distributed across `pending`, `verified`, `rejected`, and `resolved`.
   - **Never seed fake BMKG telemetry (`earthquakes`, `weather_alerts`) or fake `sync_logs`** — populate those only via real BMKG syncs.
8. **Auth routing:** Post-login/register redirects `admin` → `/admin/dashboard` and `user` → `/pantauan`; `/dashboard` redirects by role instead of rendering Breeze's placeholder view.
9. **Testing discipline:** Each sprint ships targeted Pest feature tests covering critical non-CRUD business rules, role/ownership guards, and BMKG failure fallbacks.

---

## Sprint 1 — Data Foundation, Sync Engine & Public Read APIs (Day 1)

**Goal:** Lock down the database schema, models, seeders, live BMKG/wilayah sync services, CLI command, role middleware/redirects, and the 6 public read `/api/v1` endpoints that Sprint 2 UI will consume.

### Tasks

- [x] **Migrations (TiDB & MySQL compatible):**
  - [x] Add `role` enum (`admin`, `user`, default `user`) to `users`.
  - [x] Create `earthquakes` (`event_hash` unique, `occurred_at`, `magnitude`, `depth_km`, `latitude`, `longitude`, `region`, `potential`, `felt_mmi`, `source_type`, `synced_at`).
  - [x] Create `weather_alerts` (`alert_hash` unique, `title`, `province`, `description`, `source_url`, `published_at`, `is_active`, `synced_at`).
  - [x] Create `watched_locations` (`user_id` FK, `label`, `adm4_code`, `province`, `regency`, `district`, `village`, nullable `latitude`, nullable `longitude`, nullable `weather_cache_json`, nullable `weather_synced_at`).
  - [x] Create `citizen_reports` (`user_id` FK, nullable `earthquake_id` FK, nullable `weather_alert_id` FK, `category` enum, `severity` enum, `location_name`, `latitude`, `longitude`, `description`, `status` enum default `pending`, nullable `verified_by` FK, nullable `admin_note`, nullable `verified_at`).
  - [x] Create `sync_logs` (`source` enum, `triggered_by` enum, `status` enum, `records_synced`, nullable `http_status`, `duration_ms`, nullable `error_message`, `created_at`).
  - [x] Create `popular_locations` (`label`, `adm4_code` unique, `province`, `regency`, `district`, `village`, `latitude`, `longitude`, `sort_order`).
- [x] **Models & Helpers:**
  - [x] Update `User` (`role` fillable, `isAdmin()`, `watchedLocations()`, `citizenReports()`, `verifiedReports()`).
  - [x] Create `Earthquake`, `WeatherAlert`, `WatchedLocation`, `CitizenReport`, `SyncLog`, `PopularLocation` with casts, scopes, and relationships.
  - [x] Add Haversine distance utility service/helper (reused by Sprint 3 `/pantauan` & API).
- [x] **Middleware & Auth Redirects:**
  - [x] Create `EnsureUserIsAdmin` middleware (registered as `admin` alias in `bootstrap/app.php`, returning HTTP 403 for non-admins).
  - [x] Update Breeze login/register redirects and `/dashboard` route (`admin` → `/admin/dashboard`, `user` → `/pantauan`).
- [x] **Seeders:**
  - [x] `UserSeeder` (`admin@siagatara.id`, `warga@siagatara.id`).
  - [x] `PopularLocationSeeder` (12–15 verified Indonesian `adm4` codes + coordinates).
  - [x] `DemoContentSeeder` (2–3 `watched_locations` + 6 realistic `citizen_reports` across all 4 statuses).
  - [x] Wire into `DatabaseSeeder`.
- [x] **Sync Engine & Region Proxy:**
  - [x] Build `BmkgSyncService`:
    - `syncEarthquakes(string $triggeredBy = 'system')` (`terkini` → `dirasakan` → `auto`, dedup on `event_hash`, `Http::timeout(8)->retry(2, 300)`, `sync_logs` audit).
    - `syncWeatherAlerts(string $triggeredBy = 'system')` (RSS XML parse, active/inactive lifecycle, `sync_logs` audit).
    - `syncWeatherForecast(string $adm4, string $triggeredBy = 'system', bool $force = false)` (2-hr DB cache TTL + stale fallback copy + `sync_logs` audit).
    - `syncAll(string $triggeredBy = 'admin')`.
    - Guarded lazy auto-sync helpers (`ensureFreshEarthquakes()`, `ensureFreshWeatherAlerts()`) with cache lock and silent MySQL fallback.
  - [x] Build `php artisan siagatara:sync-bmkg` command (`--source=all|gempa|nowcast`).
  - [x] Build `RegionProxyController` proxying `wilayah.id` (`provinces`, `regencies`, `districts`, `villages`) with 24-hour cache.
- [x] **6 Public Read `/api/v1` Endpoints:**
  - [x] `GET /api/v1/regions/{level}` (`provinces`, `regencies`, `districts`, `villages` + `?parent=`).
  - [x] `GET /api/v1/weather/{adm4}` (3-day forecast + smart cache + stale fallback).
  - [x] `GET /api/v1/earthquakes` (paginated, filters: `min_magnitude`, `source_type`, `search`).
  - [x] `GET /api/v1/earthquakes/{id}` (single earthquake + linked `verified` citizen reports).
  - [x] `GET /api/v1/weather-alerts` (filters: `active_only`, `province`).
  - [x] `GET /api/v1/reports` (only `status = verified`, filters: `category`, `severity`).
- [x] **Targeted Pest Tests (Sprint 1):**
  - [x] `BmkgSyncService` earthquake & nowcast parsing, dedup, and `is_active` deactivation (using `Http::fake()`).
  - [x] Upstream BMKG HTTP 500/timeout fallback preserves cached MySQL rows & records `failed` row in `sync_logs`.
  - [x] `RegionProxyController` 24-hour caching & invalid level validation.
  - [x] All 6 public read `/api/v1` endpoints return expected payloads/filters (including `reports` hiding non-verified rows).

### Verification Gate

1. [x] `php artisan migrate:fresh --seed` succeeds cleanly on local MySQL.
2. [x] `php artisan siagatara:sync-bmkg` populates live `earthquakes`, `weather_alerts`, and `sync_logs` rows.
3. [x] All 6 public read `/api/v1` endpoints verified returning live JSON.
4. [x] `php artisan test` passes all Pest tests (42 passed, 176 assertions) and `./vendor/bin/pint --test` passes.
5. [x] Git commit Sprint 1 (`ff0561f`) → request user confirmation before Sprint 2.

---

## Sprint 2 — Design System Shell & Public Monitoring Portal (Day 2)

**Goal:** Build the cohesive "Buletin Klimatologi Nusantara" Blade layout and all public pages backed by live cached data, Leaflet maps, Chart.js, and 4-level `adm4` region selector.

### Tasks

- [x] **Design System & Shared Layouts (`DESIGN.md` + `siagatara-ui.figcraft` cross-check):**
  - [x] Define `DESIGN.md` color tokens & utility styles in `resources/css/app.css` (Inter + JetBrains Mono Google Fonts/fallback, archival paper `#F4F5F2`, graphite shell `#16212A`, 4 non-overlapping domain inks, flat-by-default borders, 600 weight ceiling).
  - [x] Public/User layout: `56px` desktop top bar with sync freshness pill (`Terakhir disinkronkan: X menit lalu`), `60px` mobile 4-tab bottom bar (`Beranda`, `Cuaca`, `Pantauan`, `Laporan`), full-width `Alert/NowcastTicker`, mandatory `Shell/FooterBMKG` attributing BMKG + `wilayah.id` + `/docs/api`.
  - [x] Reusable Blade components for dual-encoded badges (`Dekat Episenter`, `Waspada Cuaca`, `Terverifikasi`, severity pills), buttons, and `Card/Autogempa`.
  - [x] Style Breeze `/login` and `/register` pages in Bahasa Indonesia matching Siagatara theme.
- [x] **Public Portal Pages:**
  - [x] `/` (**Beranda Monitoring**): Active nowcast ticker, `Card/Autogempa` (WIB time, magnitude badge, depth, potential/MMI, freshness stamp), dominant 2-layer Leaflet map (Layer 1 circular seismic dots green `< 4.5` / yellow `4.5–5.4` / red `≥ 5.5`; Layer 2 rounded-square Citizen Indigo pins), quick weather widget linking to `/cuaca`, 5 latest `verified` citizen reports.
  - [x] `/gempa` & `/gempa/{earthquake}` (**Arsip & Detail Gempa**): Filter bar (`min_magnitude`, `source_type`, region search), paginated list, detail view with mini Leaflet epicenter map & linked `verified` citizen reports (zero `.mmi.jpg` hotlinks).
  - [x] `/cuaca` (**Prakiraan Cuaca 3 Harian**): 12–15 `popular_locations` 1-click shortcut chips, 4-level cascading dropdown via Alpine.js + Fetch calling `/api/v1/regions/{level}`, current + 3-day cards with official BMKG SVG icons, Chart.js 3-day temperature line chart, `"Simpan ke Wilayah Pantauan"` action for authenticated users.
  - [x] `/peringatan-dini` (**Peringatan Dini Cuaca / Nowcast**): Province + active status filters, alert cards with title, published time, affected districts, and BMKG source link.
  - [x] `/laporan` (**Feed Laporan Warga Terverifikasi**): `category` & `severity` filters, `verified`-only list, `"Kirim Laporan Kondisi"` CTA (`/laporan/buat` for auth, `/login` for guest).
- [x] **Targeted Pest Tests (Sprint 2):**
  - [x] All public routes (`/`, `/gempa`, `/cuaca`, `/peringatan-dini`, `/laporan`, `/login`, `/register`) return HTTP 200 with BMKG footer attribution and zero `.mmi.jpg` references.
  - [x] `/laporan` displays only `verified` reports; `/` degrades gracefully when cached data exists and BMKG fails.

### Verification Gate

1. [x] `npm run build` succeeds cleanly.
2. [x] Every public page verified across desktop & mobile widths against `DESIGN.md` and `siagatara-ui.figcraft`.
3. [x] 2-layer Leaflet map toggles, 4-level `adm4` cascading dropdown, and Chart.js temperature trend verified live.
4. [x] `php artisan test` passes (58 passed, 328 assertions) and `./vendor/bin/pint --test` passes.
5. [x] Git commit Sprint 2 (`66b8a1a`) → request user confirmation before Sprint 3.

---

## Sprint 3 — Multi-Role Non-CRUD Workflows (Day 3)

**Goal:** Deliver the two signature non-CRUD pillars (Watched Locations & Citizen Report Moderation) plus Personal Sanctum API Token management.

### Tasks

- [x] **Pillar 1 — `/pantauan` (Wilayah Pantauan Pribadi):**
  - [x] Quota header (`"X / 5 Lokasi"`) and `"+ Tambah Wilayah Pantauan"` form (4-level `adm4` dropdown + custom `label` + support saving directly from `/cuaca`).
  - [x] Hard backend limit of 5 watched locations per account (reject 6th with validation error).
  - [x] Auto-populate `latitude`, `longitude`, and initial `weather_cache_json` from BMKG (or `popular_locations`); allow nullable fallback (`"Menunggu sinkronisasi koordinat"`) if BMKG times out and backfill on `"Sync Now"`.
  - [x] Per-card Haversine distance to latest earthquake + `"Dekat Episenter (< 150 km)"` badge.
  - [x] Per-card automatic nowcast matching (`is_active = true` matching `province` or `district`) + `"Waspada Cuaca"` badge.
  - [x] `"Sync Now"` per-location weather refresh and ownership-checked delete.
- [x] **Pillar 2 — `/laporan-saya` & `/laporan/buat` (Laporan Warga):**
  - [x] Create/edit form with category, severity, `location_name`, interactive Leaflet Pin Picker (`latitude`/`longitude`), description, optional active earthquake or nowcast dropdown (strictly no photo upload).
  - [x] `/laporan-saya` table showing status badge and `admin_note`, hiding edit/delete once moderated.
  - [x] Server-side ownership check & `pending`-only edit/delete lock (HTTP 403 once `verified`, `rejected`, or `resolved`).
  - [x] Named Laravel Rate Limiter (`citizen-reports`: 5 submissions/hour/user, HTTP 429) shared by web and API.
- [x] **Admin Moderation — `/admin/laporan`:**
  - [x] Admin sidebar layout (`220px` `#16212A` per `DESIGN.md` + `Shell/FooterBMKG`).
  - [x] Status tabs (`pending`, `verified`, `rejected`, `resolved`), report inspection pane with mini Leaflet map, `admin_note` input, and `"Verifikasi"`, `"Tolak"`, `"Tandai Selesai"` actions.
  - [x] Enforce allowed transitions (`pending → verified`, `pending → rejected`, `verified → resolved`), writing `verified_by`, `verified_at`, and `admin_note`.
- [x] **Personal API Tokens — `/profile/api-tokens`:**
  - [x] Create Sanctum Bearer token by name, show full plain-text token once in copyable box, list active tokens (name, created/last used) with Revoke button, link to `/docs/api`.
- [x] **Targeted Pest Tests (Sprint 3):**
  - [x] 5-location quota rejection on 6th location; ownership check on delete/sync.
  - [x] Haversine `< 150 km` badge logic and nowcast province/district matching.
  - [x] Citizen report `pending` edit/delete lock (403 after moderation), 5/hour rate limit (429), and admin transition matrix + non-admin 403 check.
  - [x] Sanctum token creation and revocation.

### Verification Gate

1. [x] End-to-end flow tested across `warga@siagatara.id` and `admin@siagatara.id`.
2. [x] `php artisan test` passes all Sprint 1–3 tests (90 passed, 605 assertions), `./vendor/bin/pint --test` passes, and `npm run build` succeeds.
3. [x] Git commit Sprint 3 (`ce69e69`) → request user confirmation before Sprint 4.

---

## Sprint 4 — Complete REST API v1, Admin Analytics & Management (Day 4)

**Goal:** Complete all 14 `/api/v1` endpoints with live Scramble OpenAPI docs and deliver the remaining admin pages (`/admin/dashboard`, `/admin/sync-logs`, `/admin/users`).

### Tasks

- [x] **Remaining 8 `/api/v1` Endpoints & Scramble Config:**
  - [x] Enable `MiddlewareAuthSecurityStrategy` in `config/scramble.php` so Bearer auth renders cleanly on `/docs/api`.
  - [x] `POST /api/v1/auth/login` (returns Sanctum Bearer token).
  - [x] `POST /api/v1/auth/logout` (`auth:sanctum`, revokes current token).
  - [x] `GET /api/v1/stats/summary` (Public — KPI totals + 3 Chart.js datasets).
  - [x] `GET /api/v1/watched-locations` (`auth:sanctum`, includes computed Haversine distance & active nowcast flag).
  - [x] `POST /api/v1/watched-locations` (`auth:sanctum`, enforces 5-location quota).
  - [x] `DELETE /api/v1/watched-locations/{id}` (`auth:sanctum`, ownership check).
  - [x] `POST /api/v1/reports` (`auth:sanctum`, shares 5/hour rate limit).
  - [x] `POST /api/v1/admin/sync` (`auth:sanctum` + `admin`, runs full BMKG sync and returns `sync_logs` summary).
- [x] **Admin Analytics & Operations Pages:**
  - [x] `/admin/dashboard`: Header with `"Sync All BMKG"` button (spinner + result summary), 4 KPI cards (total archived earthquakes, active nowcast alerts, pending/verified reports, BMKG sync success rate %), and 3 Chart.js charts backed by `/api/v1/stats/summary` (magnitude buckets bar chart, report category/status doughnut chart, 7–14 day earthquakes + reports line chart).
  - [x] `/admin/sync-logs`: Paginated `sync_logs` audit table ordered newest first.
  - [x] `/admin/users`: Registered users table with `user` ↔ `admin` role toggle (with self-demotion guard).
  - [x] *(Optional bonus — only if ahead of schedule)* Native streamed CSV export of citizen reports on `/admin/dashboard`.
- [x] **Targeted Pest Tests (Sprint 4):**
  - [x] API login/logout token lifecycle, protected endpoints returning 401 without token, admin sync returning 403 for regular user.
  - [x] API watched-location quota (422 on 6th) and API report rate limit (429 on 6th/hr).
  - [x] `/api/v1/stats/summary` payload shape, `/docs/api` accessible as guest, and admin pages returning 403 for non-admins.

### Verification Gate

1. [x] All 14 `/api/v1` endpoints verified and visible on `/docs/api` without login, with BMKG source description.
2. [x] `/admin/dashboard` KPIs, 3 Chart.js charts, `"Sync All BMKG"`, `/admin/sync-logs`, and `/admin/users` verified live.
3. [x] `php artisan test` passes full suite (147 passed, 1212 assertions), `./vendor/bin/pint --test` passes, and `npm run build` succeeds.
4. [x] Merge Sprint 4 to `main` (PR #1, commit `b665778`) → proceed to Sprint 5.

---

## Sprint 5 — VPS Docker Packaging, Production Hardening & Verification (Day 5)

**Goal:** Package Siagatara as a production Docker Compose stack (`db`, `app`, `scheduler`) for a 1–2 GB RAM VPS behind a host-level Nginx reverse proxy (while preserving TiDB Cloud TLS portability via `MYSQL_ATTR_SSL_CA`), harden HTTPS/scheduler/production seeding, and verify end-to-end locally.

### Tasks

- [x] **Clean Production Bootstrap (`ProductionSeeder`) & App Hardening:**
  - [x] Expose `config/siagatara.php` (`SEED_ADMIN_NAME`, `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD`) compatible with `config:cache`.
  - [x] Implement `ProductionSeeder` seeding all 19 **Popular Locations** and creating 1 `admin` user idempotently (`firstOrCreate`) without overwriting existing credentials or inserting demo citizen accounts, **Watched Locations**, or **Citizen Reports**.
  - [x] Force `https` URL scheme conditionally in `AppServiceProvider` when `APP_URL` starts with `https://` while keeping `http://` untouched for local container verification.
  - [x] Register `siagatara:sync-bmkg` every 10 minutes with `withoutOverlapping(10)` in `routes/console.php`.
- [x] **Multi-Stage Docker Packaging & Role-Aware Entrypoint:**
  - [x] Create multi-stage `Dockerfile` (Node 22 Vite/Tailwind v4 build → PHP 8.2 Composer `--no-dev` → `php:8.2-fpm-alpine` + Nginx + Supervisor + `pdo_mysql`, `opcache`, `ca-certificates`) and `.dockerignore` (stripping host `bootstrap/cache/*.php`).
  - [x] Create memory-tuned PHP-FPM (`pm = ondemand`), OPcache, Nginx (`127.0.0.1:8080`, `stdout`/`stderr`), Supervisor, and role-aware `docker/entrypoint.sh` (`web`, `scheduler`, and command pass-through).
- [x] **VPS Docker Compose Stack, Proxy, Backup & Docs:**
  - [x] Create `docker-compose.yml` (`db` MariaDB 11.4, `app` bound to `127.0.0.1:${APP_PORT:-8080}:8080`, `scheduler` running `schedule:work`), `.env.docker.example`, `deploy/nginx/siagatara.conf.example`, and executable `deploy/scripts/backup-db.sh`.
  - [x] Add `docs/DEPLOY_VPS.md`, `docs/adr/0003-vps-docker-compose-deployment.md`, and VPS quickstart in `README.md`.

### Verification Gate

1. [x] `php artisan test` passes full suite (`157 passed, 1312 assertions`), `./vendor/bin/pint --test` passes, and `npm run build` succeeds.
2. [x] Live local Docker Compose E2E verification passes (`db`, `app`, `scheduler` healthy; `/up` 200; `/` & `/cuaca` 19 **Popular Locations**; `/docs/api` & `/docs/api.json` with BMKG attribution; admin `/login` to `/admin/dashboard`; zero `warga@siagatara.id` or demo reports; `scheduler` running `schedule:work`; `backup-db.sh` producing valid `.sql.gz`).
3. [x] Ready for final review and release on `main` (uncommitted per user instruction).

---

## Next Session Kickoff

To resume in the next session, start directly with:

> Read `SPRINT.md`, `PRD.md`, `DESIGN.md`, and `siagatara-ui.figcraft`, then execute **Sprint 2 — Design System Shell & Public Monitoring Portal** following the Sprint 2 checklist and verification gate.
