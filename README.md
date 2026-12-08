# Siagatara

Siagatara is a Bahasa Indonesia web portal for Indonesian earthquake monitoring, 3-day village weather forecasts, early weather warnings, called nowcast alerts, and verified citizen reports. The name combines Siaga with tara from Nusantara. The application pulls official Open Data from Badan Meteorologi, Klimatologi, dan Geofisika, known as BMKG, caches records in MySQL, renders interactive maps and charts in Laravel Blade, and exposes a REST API at `/api/v1` with public OpenAPI documentation at `/docs/api`.

## Key advantages

- **Verified citizen reports on a shared 2-layer map.** Signed-in users pin local flooding, landslides, extreme rain, high winds, or earthquake damage on a Leaflet map. Each report can also link to an active BMKG earthquake or nowcast alert. Admins verify submissions before publication, so the home map at `/` plots official BMKG epicenters on Layer 1 alongside verified citizen reports on Layer 2.
- **Personal watched locations with automatic risk checks.** Users save up to 5 `adm4` village locations such as home or office at `/pantauan`. The backend computes the Haversine distance from each saved location to the latest epicenter and flags locations under 150 km. Each card also matches active nowcast alerts by province and district.
- **Accumulated earthquake archive with local MySQL fallback.** `BmkgSyncService` fetches upstream feeds with an 8-second timeout and 2 retries, deduplicates events by `event_hash`, and stores them in MySQL. The archive at `/gempa` retains records beyond the 15-event limit of raw BMKG feeds and serves cached MySQL data when upstream servers time out.
- **Unified JSON REST API with public OpenAPI docs.** Siagatara normalizes earthquake JSON feeds, `adm4` village weather forecasts, RSS XML nowcast alerts, and `wilayah.id` region codes into 14 JSON endpoints under `/api/v1`. Client applications authenticate with Laravel Sanctum Bearer tokens and read interactive documentation at `/docs/api` without parsing XML.
- **Emergency-focused home screen for mobile and desktop.** The public home page presents five urgent items in one view: the active nowcast ticker, the latest earthquake card in WIB, the 2-layer interactive map, 3-day village weather forecasts, and verified citizen reports.

## Features

### Public monitoring portal

- **Home monitoring dashboard at `/`.** Displays an active nowcast alert ticker, the latest `autogempa` earthquake card with WIB timestamps and `"Terakhir disinkronkan: X menit lalu"`, a 2-layer Leaflet map for earthquake epicenters and verified citizen reports, a quick weather widget, and the 5 latest verified citizen reports.
- **Earthquake archive at `/gempa`.** Filters archived earthquakes by minimum magnitude, source type `auto`, `terkini`, or `dirasakan`, and region text. Each detail view shows a Leaflet epicenter map and linked verified citizen reports.
- **3-day village weather forecast at `/cuaca`.** Provides 10 to 15 popular city and village shortcuts, a 4-level cascading region selector from province to village `adm4`, BMKG SVG weather cards, a Chart.js 3-day temperature chart, and a save button for authenticated users.
- **Nowcast alerts at `/peringatan-dini`.** Lists BMKG early weather warnings with province and active status filters, affected districts, and links to official BMKG pages.
- **Verified citizen reports at `/laporan`.** Displays public citizen reports with `status = verified`, filtered by category and severity.

### Authenticated user workflows

- **Watched locations at `/pantauan`.** Authenticated users monitor up to 5 saved `adm4` locations. Each card shows cached weather data, a `"Sync Now"` refresh button, the Haversine distance in kilometers to the latest earthquake with a `"Dekat Episenter (< 150 km)"` badge when under 150 km, and a `"Waspada Cuaca"` badge when an active nowcast matches the location's province or district.
- **Citizen report submission at `/laporan/buat` and `/laporan-saya`.** Users submit field reports with category `gempa`, `banjir`, `angin_kencang`, `hujan_ekstrem`, or `longsor`, severity `rendah`, `sedang`, or `tinggi`, Leaflet Pin Picker coordinates, and optional links to an earthquake or nowcast alert. A rate limiter caps submissions at 5 reports per hour per user. Users can edit or delete their own reports only while `status` is `pending`.
- **Personal API tokens at `/profile/api-tokens`.** Users create and revoke Laravel Sanctum Bearer tokens for `/api/v1` access.

### Admin workflows

- **Analytics dashboard at `/admin/dashboard`.** Displays 4 KPI cards, 3 Chart.js charts covering magnitude distribution, citizen reports by category and status, and daily trends, plus a `"Sync All BMKG"` action.
- **Report moderation at `/admin/laporan`.** Groups reports by `pending`, `verified`, `rejected`, and `resolved`. Admins verify, reject, or resolve reports with moderation notes and a mini location map.
- **Sync audit logs at `/admin/sync-logs`.** Displays a paginated history of every BMKG sync run with source, trigger, status, synced record count, HTTP status, duration in milliseconds, and error message.
- **User role management at `/admin/users`.** Lists registered accounts and switches roles between `user` and `admin`.

## Tech stack

| Layer | Technology |
| :--- | :--- |
| Backend | Laravel 12, PHP 8.2+, Laravel Breeze with Blade, Laravel Sanctum |
| Database | MariaDB 11.4 in Docker Compose (TiDB Cloud Starter TLS supported) |
| Frontend | Tailwind CSS v4 with `@tailwindcss/vite`, Alpine.js, Fetch API, Vite |
| Maps and charts | Leaflet.js with OpenStreetMap, Chart.js |
| API documentation | `dedoc/scramble` at `/docs/api` |
| Testing and formatting | Pest 3 with SQLite `:memory:`, Laravel Pint |
| Production hosting | Self-managed VPS via Docker Compose behind host Nginx reverse proxy |

## External data sources and resilience

Siagatara pulls data from 3 BMKG public endpoints and `wilayah.id` with no API keys required:

| Source | Endpoint | Handling |
| :--- | :--- | :--- |
| BMKG earthquakes | `autogempa.json`, `gempaterkini.json`, `gempadirasakan.json` | Deduplicated by `event_hash` and stored in `earthquakes`. |
| BMKG 3-day village weather | `api.bmkg.go.id/publik/prakiraan-cuaca?adm4={code}` | Cached per `adm4` code for 1 to 3 hours. |
| BMKG nowcast alerts | `www.bmkg.go.id/alerts/nowcast/id` RSS XML | Parsed with `simplexml_load_string()`, deduplicated by `alert_hash`, and stored in `weather_alerts`. |
| Indonesian regions | `wilayah.id/api/*` | Proxied through `/api/v1/regions/{level}` with a 24-hour cache. |

`BmkgSyncService` sends outbound requests with `Http::timeout(8)->retry(2, 300)`. If BMKG times out or returns an error after retries, the application serves cached MySQL records, keeps showing `"Terakhir disinkronkan: X menit lalu"`, and writes a `failed` row to `sync_logs`.

Two infrastructure constraints shape the design:

- Siagatara renders Leaflet epicenter maps instead of hotlinking BMKG `.mmi.jpg` shakemap images, which return HTTP 403.
- Citizen reports store text and coordinates without image uploads because Render Free Tier wipes local container disks on restart.

## Local setup

### Prerequisites

- PHP 8.2 or newer with `pdo_mysql`, `xml`, `mbstring`, and `curl`
- Composer
- Node.js and npm
- MySQL or MariaDB, such as local XAMPP

### Installation

```bash
git clone <repository-url>
cd siagatara
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Update `.env` with your local MySQL credentials for `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. Keep `APP_TIMEZONE=Asia/Jakarta` so operational timestamps stay in WIB.

Create the database, run migrations and seeders, and fetch initial BMKG data:

```bash
php artisan migrate --seed
php artisan siagatara:sync-bmkg
```

Start the local development server and Vite watcher:

```bash
composer dev
```

Or run them in separate terminals:

```bash
php artisan serve
npm run dev
```

### Seeded local accounts

`UserSeeder` creates two demo accounts with password `password`:

| Role | Email | Password |
| :--- | :--- | :--- |
| Admin | `admin@siagatara.id` | `password` |
| User | `warga@siagatara.id` | `password` |

## Common commands

```bash
# Sync all BMKG sources
php artisan siagatara:sync-bmkg

# Sync a single source: all, gempa, or nowcast
php artisan siagatara:sync-bmkg --source=gempa
php artisan siagatara:sync-bmkg --source=nowcast

# Run Pest test suite on SQLite :memory:
php artisan test

# Check PHP code formatting with Laravel Pint
./vendor/bin/pint --test

# Build production Vite assets
npm run build
```

## REST API

Siagatara exposes 14 JSON endpoints under `/api/v1`. Interactive OpenAPI documentation is open to the public at `/docs/api`.

| Method | Endpoint | Auth | Purpose |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/login` | Public | Issues a Sanctum Bearer token |
| `POST` | `/api/v1/auth/logout` | Sanctum | Revokes the active Bearer token |
| `GET` | `/api/v1/earthquakes` | Public | Lists earthquakes with `min_magnitude`, `source_type`, and `search` filters |
| `GET` | `/api/v1/earthquakes/{id}` | Public | Returns one earthquake with linked verified citizen reports |
| `GET` | `/api/v1/weather-alerts` | Public | Lists nowcast alerts with `active_only` and `province` filters |
| `GET` | `/api/v1/weather/{adm4}` | Public | Returns cached 3-day BMKG weather forecast for an `adm4` code |
| `GET` | `/api/v1/regions/{level}` | Public | Proxies `wilayah.id` region levels with a 24-hour cache |
| `GET` | `/api/v1/reports` | Public | Lists verified citizen reports |
| `GET` | `/api/v1/stats/summary` | Public | Returns KPI counts and chart series for `/admin/dashboard` |
| `GET` | `/api/v1/watched-locations` | Sanctum | Lists the user's watched locations with earthquake distance and nowcast status |
| `POST` | `/api/v1/watched-locations` | Sanctum | Adds a watched location, up to 5 per user |
| `DELETE` | `/api/v1/watched-locations/{id}` | Sanctum | Deletes an owned watched location |
| `POST` | `/api/v1/reports` | Sanctum | Submits a citizen report, limited to 5 per hour |
| `POST` | `/api/v1/admin/sync` | Sanctum, Admin | Runs a full BMKG sync and returns `sync_logs` results |

## Project documentation

- [PRD.md](PRD.md) covers full product requirements, database schema, `/api/v1` contracts, and the deployment checklist.
- [DESIGN.md](DESIGN.md) defines visual tokens, typography, layout geometry, map and chart styling, and Bahasa Indonesia UI copy.
- [BLUEPRINT.md](BLUEPRINT.md) documents system architecture and data-flow diagrams.
- [PRODUCT.md](PRODUCT.md) explains product positioning and user outcomes.
- [AGENTS.md](AGENTS.md) lists engineering rules, component conventions, and verification gates.
- [GLOSSARY.md](GLOSSARY.md) defines domain terminology.
- [docs/DEPLOY_VPS.md](docs/DEPLOY_VPS.md) covers VPS Docker Compose deployment, 2 GB swap setup, host Nginx + Certbot HTTPS, and database backups.

## Deployment

Siagatara ships with a multi-stage `Dockerfile` and `docker-compose.yml` (`db`, `app`, and `scheduler` services) designed for a 1–2 GB RAM VPS behind a host-level Nginx reverse proxy:

```bash
cp .env.docker.example .env
# Set APP_KEY, APP_URL=https://..., DB_PASSWORD, DB_ROOT_PASSWORD, and SEED_ADMIN_*
docker compose up -d --build
```

1. `app` binds strictly to `127.0.0.1:${APP_PORT:-8080}:8080`, runs migrations, seeds the 19 **Popular Locations** and initial admin via `ProductionSeeder`, warms Laravel and Scramble caches, and triggers a non-blocking initial BMKG sync if `earthquakes` is empty.
2. `scheduler` runs `php artisan schedule:work` to execute `siagatara:sync-bmkg` every 10 minutes with overlap protection.
3. Host Nginx terminates HTTPS via Certbot using [deploy/nginx/siagatara.conf.example](deploy/nginx/siagatara.conf.example), and [deploy/scripts/backup-db.sh](deploy/scripts/backup-db.sh) creates compressed `.sql.gz` backups.

See [docs/DEPLOY_VPS.md](docs/DEPLOY_VPS.md) for the complete VPS provisioning, swap setup, TiDB Cloud TLS option, and verification guide.

## Data attribution and license

Earthquake, weather forecast, and early weather warning data come from Badan Meteorologi, Klimatologi, dan Geofisika Open Data. Official BMKG attribution appears in the footer of every web page and in `/docs/api`.

This project is open-source software licensed under the MIT License.
