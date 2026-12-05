# Siagatara — Project Rules & Engineering Guide

Shared engineering rules for **AI agents** and **human contributors** working on Siagatara (Bahasa Indonesia earthquake, village weather, nowcast alert, and citizen report portal built on Laravel 12).

## Authoritative Docs (Read on Demand)

Do not guess requirements, schemas, or visual tokens—read the authoritative doc when your task touches its scope:

- **Features, roles, DB schema, `/api/v1` contracts, deployment checklist** → read `PRD.md`.
- **Visual tokens, typography, layout geometry, map/chart styling, UI copy** → read `DESIGN.md`.
- **High-level system architecture and data-flow diagrams** → read `BLUEPRINT.md`.
- **Product positioning and user outcomes** → read `PRODUCT.md`.

---

## 1. Component-Based Project Structure

Build both UI and backend from small, composable units with clear ownership.

### Frontend & Blade Components

Organize Blade views around reusable components under `resources/views/components/`:

```text
resources/views/
├── components/
│   ├── ui/          # Primitives: button, badge, card, modal, alert, input, empty-state
│   ├── layout/      # Shared shells: public-shell, admin-shell, navbar, mobile-nav, bmkg-footer, nowcast-ticker
│   ├── maps/        # Leaflet wrappers: interactive-map, epicenter-mini-map, pin-picker
│   ├── charts/      # Chart.js wrappers: temperature-chart, admin-bar-chart, admin-doughnut-chart, admin-trend-chart
│   ├── earthquake/  # Domain cards/filters: autogempa-card, earthquake-row, filter-bar
│   ├── weather/     # Domain cards/controls: region-cascade-select, shortcut-bar, forecast-day-card
│   ├── report/      # Domain cards/forms: report-card, moderation-card, report-form
│   └── watched/     # Domain cards: watched-location-card, quota-header
└── pages/           # Route-level pages grouped by area (public/, user/, admin/)
```

- **Pages compose components**: Route views assemble layout and domain components and pass explicit props (`@props([...])`). Split any Blade view exceeding ~150 lines into focused child components.
- **Modular JavaScript**: Place interactive logic (Leaflet maps, Pin Picker, Chart.js builders, Alpine `x-data` region cascade) in ES modules under `resources/js/components/` and register them in `resources/js/app.js`. Pass server data through JSON `data-*` attributes or `@js(...)` props—keep Blade views free of multi-line inline `<script>` blocks.

### Backend Modularity

Keep controllers thin (HTTP input/response orchestration only) and separate responsibilities by layer:

- `app/Services/` — External API clients and domain logic (`BmkgSyncService`, `HaversineService`, `WeatherForecastService`).
- `app/Http/Requests/` — Dedicated Form Request classes for all validation and request-level authorization.
- `app/Http/Resources/` — Eloquent API Resources for `/api/v1` responses so JSON contracts stay consistent and Scramble infers schemas cleanly.
- `app/Policies/` — Record ownership and state-transition authorization (`WatchedLocationPolicy`, `CitizenReportPolicy`).
- `app/Enums/` — PHP 8.2 backed enums as the single source of truth for `UserRole`, `ReportCategory`, `ReportSeverity`, `ReportStatus`, `EarthquakeSource`, `SyncSource`, `SyncTrigger`, and `SyncStatus`.

---

## 2. Code Readability Standards

Write code that a new developer or fresh agent session understands on the first read.

- **Formatting**: Format all PHP files with Laravel Pint (`./vendor/bin/pint`). Match Laravel conventions for Blade and ES modules.
- **Language boundary**:
  - Write code identifiers (classes, methods, variables, migrations, route names, tests, commit messages) in **English**.
  - Write all user-facing UI labels, badges, validation messages, flash messages, and `/docs/api` descriptions in **Bahasa Indonesia**.
- **Clear naming**: Use explicit domain names (`calculateDistanceKm`, `isNearEpicenter`, `matchActiveNowcasts`). Use full words rather than cryptic abbreviations (`$earthquake` instead of `$eq`, `$location` instead of `$loc`).
- **Flat, simple logic**:
  - Favor **early returns / guard clauses** over deep `if/else` trees (keep nesting ≤ 3 levels).
  - Keep methods single-purpose (~30–40 lines max). Extract a private helper or service method when a function mixes fetching, transforming, and persisting.
- **Explicit types**: Declare parameter types, return types, and typed properties on all PHP classes and Form Requests. Explicit types catch bugs early and drive accurate Scramble OpenAPI generation.
- **Intent-only comments**: Comment *why* a non-obvious constraint exists (e.g., BMKG 403 shakemap workaround, TiDB TLS, Haversine 150 km threshold); let clear naming explain *what* the code does.

---

## 3. BMKG Integration & Resilience Guardrails

- **Centralized fetching**: Route all outbound BMKG calls through `BmkgSyncService` using `Http::timeout(8)->retry(2, 300)`. Keep controllers and Blade views decoupled from live external HTTP calls.
- **Graceful MySQL fallback**: When BMKG times out or errors after retries, serve cached MySQL records, keep displaying `"Terakhir disinkronkan: X menit lalu"`, and record a `failed` row in `sync_logs` (`http_status`, `duration_ms`, `error_message`).
- **Cached region proxy**: Proxy all 4 `wilayah.id` levels through `RegionProxyController` (`/api/v1/regions/{level}`) with a 24-hour cache.
- **Map & report storage constraints**:
  - Render Leaflet epicenter maps instead of BMKG `.mmi.jpg` shakemap URLs (BMKG returns HTTP 403).
  - Store text and Leaflet Pin Picker coordinates only on citizen reports; omit file/photo uploads because Render Free Tier uses ephemeral disk storage.
- **Mandatory BMKG attribution**: Keep official BMKG data-source attribution in the shared `bmkg-footer` component (rendered on every web page) and in `config/scramble.php` (`/docs/api`).

---

## 4. Security, Ownership & Abuse-Prevention Invariants

- **Admin isolation**: Protect every `/admin/*` web route and `/api/v1/admin/*` API route with admin role middleware returning HTTP `403` for non-admin accounts.
- **Ownership & quota enforcement**:
  - Enforce the hard **5 watched locations per user** cap in both web and `/api/v1/watched-locations` endpoints.
  - Restrict watched-location mutations to the owning user via `WatchedLocationPolicy`.
  - Allow users to edit or delete their own citizen report **only while `status === pending`**; return HTTP `403` once moderated (`verified`, `rejected`, `resolved`).
- **Rate limiting**: Apply a shared **5 submissions per hour per user** Laravel Rate Limiter across both `/laporan/buat` and `POST /api/v1/reports` (returning HTTP `429` when exceeded).
- **Public visibility boundary**: Expose only `status === verified` citizen reports on `/laporan`, home map Layer 2, earthquake detail linked reports, and `GET /api/v1/reports`.

---

## 5. Design System & Tailwind v4 Guardrails

- **Tailwind v4 only**: Define Siagatara design tokens in `resources/css/app.css` inside `@theme` using `@tailwindcss/vite` and `@plugin '@tailwindcss/forms'`. Keep the repo free of v3 `tailwind.config.js` / `postcss.config.js`.
- **Visual invariants** (full token table in `DESIGN.md`):
  - **Flat-by-default**: Use crisp `1px` hairline borders (`#CFD6D2`); reserve drop shadows exclusively for floating Leaflet map popups and Pin Picker tooltips.
  - **Typography**: Pair `Inter` (UI) with `JetBrains Mono` (magnitudes, coordinates, WIB timestamps, `adm4` codes, sync logs). Keep font weights at or below `600` (`font-semibold`).
  - **Cartographic distinction**: Render BMKG earthquake epicenters as **circular** markers (`rounded-full`) and verified citizen reports as **rounded-square** markers (`rounded`) in Citizen Indigo (`#384B96`).
  - **Frontend libs**: Bundle `leaflet` and `chart.js` via Vite (`npm`); load `Inter` and `JetBrains Mono` via Google Fonts.

---

## 6. Database & Timezone Compatibility

- **Dual-MySQL compatibility**: Write migrations that run identically on local XAMPP MySQL/MariaDB and production TiDB Cloud Starter (explicit `decimal` precision/scale, standard `utf8mb4_unicode_ci`, standard indexes, and TLS via `MYSQL_ATTR_SSL_CA` in `config/database.php`).
- **WIB timestamps**: Keep `APP_TIMEZONE=Asia/Jakarta` and format displayed operational timestamps in WIB.

---

## 7. Testing & Verification Gate (Pest)

- **Test framework**: Write tests in **Pest** (`tests/Feature/`, `tests/Unit/`). Tests run against SQLite `:memory:` configured in `phpunit.xml`.
- **Fake external HTTP**: Always stub BMKG and `wilayah.id` calls with `Http::fake()` in automated tests—keep the test suite offline and deterministic.
- **Required coverage**: Every feature change adds or updates Pest tests covering happy paths, authorization/ownership (`403`), quota/validation errors (`422`), rate limits (`429`), and BMKG failure fallbacks.
- **Done criteria**: Before considering any task complete, every applicable check must pass:
  1. `php artisan test` — all Pest tests green.
  2. `./vendor/bin/pint --test` — zero formatting violations.
  3. `npm run build` — Vite production bundle succeeds (whenever CSS, JS, or Blade views change).

---

## 8. Git & Maintenance Discipline

- **Conventional Commits**: Prefix commits with `feat:`, `fix:`, `refactor:`, `test:`, `docs:`, or `chore:` (e.g., `feat: add BmkgSyncService with retry and MySQL fallback`).
- **Keep `AGENTS.md` lean**: Update this file only for durable cross-cutting rules or architectural conventions; keep feature specs in `PRD.md` and visual specs in `DESIGN.md`.
