# Siagatara product requirements document

Siagatara is a Bahasa Indonesia web portal for Indonesian earthquake monitoring, village-level weather forecasts, early weather warnings, called nowcast alerts in this document, and verified citizen reports. The name combines the Indonesian word Siaga with tara from Nusantara. The application pulls official Open Data from Badan Meteorologi, Klimatologi, dan Geofisika, referred to as BMKG, and caches those records in MySQL. It renders maps and charts in Laravel Blade views and exposes an internal REST API at `/api/v1` with interactive documentation at `/docs/api`.

| Attribute | Decision |
| :--- | :--- |
| Product name | Siagatara |
| UI language | Bahasa Indonesia |
| Team size and timeline | 1 developer, 3 to 5 days |
| Local workspace | `/home/syam/xampp/htdocs/siagatara` |
| Application stack | Laravel 12, PHP 8.2, MySQL on local XAMPP, Laravel Breeze with Blade, Tailwind CSS, Alpine.js, and Fetch API |
| API stack | Consumes 3 BMKG services and `wilayah.id`, and exposes `/api/v1` with Laravel Sanctum and `dedoc/scramble` at `/docs/api` |
| Maps and charts | Leaflet.js with OpenStreetMap, Chart.js |
| Production hosting | Render Free Docker Web Service and TiDB Cloud Starter at Rp 0 with no credit card |
| Mandatory attribution | Credit BMKG as the data source in the footer of every web page and in the `/docs/api` description |

## 1. Purpose and goals

Indonesians who want current earthquake data, village-level weather forecasts, and active nowcast alerts have to check separate BMKG pages, and those pages do not show verified local conditions reported by residents. Siagatara combines official BMKG feeds with moderated citizen reports in one portal and adds personal location monitoring.

The MVP achieves 5 measurable outcomes within 3 to 5 days:

1. Sync BMKG earthquake feeds, 3-day `adm4` weather forecasts, and RSS nowcast alerts into MySQL, and continue serving cached MySQL records if BMKG returns an error or times out.
2. Let guests browse earthquakes, 3-day village weather forecasts, active nowcast alerts, and verified citizen reports on a shared interactive map and dedicated pages.
3. Let authenticated users track up to 5 watched locations with automatic earthquake proximity checks under 150 km and automatic nowcast alert matching.
4. Let authenticated users submit map-pinned citizen reports capped at 5 reports per hour, and let admins verify, reject, or resolve those reports.
5. Expose 14 REST API endpoints under `/api/v1` with public OpenAPI documentation at `/docs/api`, and deploy the full application to Render and TiDB Cloud Starter at Rp 0.

## 2. Scope

### In scope for MVP

- Automated and on-demand sync from 3 BMKG public endpoints and a cached proxy for `wilayah.id` administrative regions.
- Public monitoring pages at `/`, `/gempa`, `/cuaca`, `/peringatan-dini`, `/laporan`, `/login`, and `/register`.
- Authenticated user workflows at `/pantauan`, `/laporan-saya`, `/laporan/buat`, and `/profile/api-tokens`.
- Admin workflows at `/admin/dashboard`, `/admin/laporan`, `/admin/sync-logs`, and `/admin/users`.
- Internal REST API v1 with Laravel Sanctum Bearer authentication and public interactive documentation via `dedoc/scramble` at `/docs/api`.
- Containerized production deployment on Render Free Docker Web Service backed by TiDB Cloud Starter over TLS.

### Optional bonus scope

- CSV export of citizen reports on `/admin/dashboard` using native Laravel response streaming. Build this only if the core MVP finishes ahead of schedule.

### Out of scope

- Photo or file uploads on citizen reports. Render Free Tier uses an ephemeral disk that wipes local uploads on container restart, so citizen reports store text and coordinates only.
- Hotlinking BMKG `.mmi.jpg` shakemap images. BMKG returns HTTP 403 for those image URLs, so Siagatara renders epicenter maps with Leaflet.js and OpenStreetMap instead.
- Paid hosting, managed cloud storage, or any service that asks for a credit card.
- Any UI language other than Bahasa Indonesia.

## 3. Users and access control

Siagatara supports 3 roles: guest, user with `role = user`, and admin with `role = admin`.

- A guest browses public disaster and weather pages, reads verified citizen reports, calls public `/api/v1` endpoints, and views `/docs/api`.
- A user signs in with Laravel Breeze, manages up to 5 watched locations, submits and manages own `pending` citizen reports, and creates or revokes personal Sanctum Bearer tokens.
- An admin has every user capability plus access to the analytics dashboard, citizen report moderation, manual full BMKG sync, sync log audit history, user role management, and optional CSV export.

| Capability or module | Guest | User | Admin |
| :--- | :---: | :---: | :---: |
| Home page, earthquake archive, nowcast alerts, `adm4` weather check, verified citizen report feed, `/docs/api` | Yes | Yes | Yes |
| Manage personal watched locations up to 5 and run per-location `"Sync Now"` | No | Yes | Yes |
| Submit citizen reports, and edit or delete own reports while status is `pending` | No | Yes | Yes |
| Create and revoke personal Laravel Sanctum Bearer tokens | No | Yes | Yes |
| Admin analytics dashboard with 4 KPI cards and 3 Chart.js charts | No | No | Yes |
| Verify, reject, or resolve citizen reports | No | No | Yes |
| Run `"Sync All BMKG"`, inspect `sync_logs`, manage user roles, and run optional CSV export | No | No | Yes |

## 4. Functional requirements

### 4.1 External data synchronization and resilience

`BmkgSyncService` fetches data from 3 official BMKG public services that require no API key and return HTTP 200 OK. `RegionProxyController` proxies 4 `wilayah.id` region endpoints.

| External source | Format | Endpoint | Sync rules and notes |
| :--- | :--- | :--- | :--- |
| BMKG latest earthquake | JSON | `https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json` | Store with `source_type = auto` and deduplicate on `event_hash`. |
| BMKG earthquakes M >= 5.0 | JSON | `https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json` | Fetch 15 recent earthquakes, store with `source_type = terkini`, and deduplicate on `event_hash`. |
| BMKG felt earthquakes | JSON | `https://data.bmkg.go.id/DataMKG/TEWS/gempadirasakan.json` | Fetch 15 felt earthquakes with MMI scale, store with `source_type = dirasakan`, and deduplicate on `event_hash`. Never hotlink `.mmi.jpg`. |
| BMKG 3-day village weather | JSON | `https://api.bmkg.go.id/publik/prakiraan-cuaca?adm4={kode_adm4}` | Example code `31.71.03.1001`. Extract temperature, humidity, wind, cloud cover, description, and official BMKG SVG weather icon URLs. |
| BMKG nowcast alerts | RSS XML | `https://www.bmkg.go.id/alerts/nowcast/id` | Parse with `simplexml_load_string()`. Extract alert title, province, affected districts, source link, and published time. Deduplicate on `alert_hash`. |
| Indonesian regions | JSON | `https://wilayah.id/api/provinces.json`, `/regencies/{code}.json`, `/districts/{code}.json`, `/villages/{code}.json` | Region codes use the same format as BMKG `adm4` codes. Serve through `RegionProxyController` with a 24-hour cache. |

#### FR-1. Retry and timeout handling

`BmkgSyncService` must call external HTTP endpoints with `Http::timeout(8)->retry(2, 300)`. This protects sync runs against brief HTTP 404 or timeout errors that happen while BMKG refreshes source files each minute.

#### FR-2. Fallback to cached MySQL data

If a request to BMKG fails after retries, the application must serve the latest saved rows from MySQL instead of returning an error page. The UI must display `"Terakhir disinkronkan: X menit lalu"` from the latest successful sync timestamp. `BmkgSyncService` must also insert a `failed` row into `sync_logs` with the HTTP status code, duration in milliseconds, and error message.

#### FR-3. Smart cache TTL and sync triggers

- Earthquakes and nowcast alerts use a MySQL cache TTL of 5 to 15 minutes.
- Weather forecasts per `adm4` code use a MySQL cache TTL of 1 to 3 hours.
- Users and admins can trigger on-demand weather sync for a single watched location via the `"Sync Now"` button.
- Admins can trigger a full earthquake and nowcast sync via the `"Sync All BMKG"` button on `/admin/dashboard` or via `POST /api/v1/admin/sync`.
- Developers and cron jobs can run `php artisan siagatara:sync-bmkg` from the terminal to sync BMKG data on demand.
- Every sync execution must write a record to `sync_logs` with `source`, `triggered_by`, `status`, `records_synced`, `http_status`, `duration_ms`, and `error_message`.

#### FR-4. Region proxy and popular shortcuts

`RegionProxyController` must proxy all 4 levels of `wilayah.id` through `/api/v1/regions/{level}` and cache each response for 24 hours. Database seeders must also provide 10 to 15 popular Indonesian city or village shortcuts with valid `adm4` codes for one-click weather lookup on `/cuaca`.

### 4.2 Public monitoring portal

Every public page renders the main navigation bar and a footer that credits BMKG as the official data source.

#### FR-5. Home monitoring page at `/`

- Display a top alert bar or ticker that shows the latest active nowcast alert.
- Display a highlight card for the latest `autogempa` earthquake with a color-coded magnitude badge, region, depth in kilometers, timestamp in WIB, tsunami potential or MMI intensity, and the `"Terakhir disinkronkan: X menit lalu"` indicator.
- Render the main interactive map with Leaflet.js and OpenStreetMap and provide 2 toggleable layers. Layer 1 plots earthquake epicenters as green circles for magnitude under 4.5, yellow circles for magnitude 4.5 to 5.4, and red circles for magnitude 5.5 or higher, each with a detail popup. Layer 2 plots verified citizen reports as pins colored by report category.
- Display a quick weather widget that links to `/cuaca`.
- Display a preview list of the 5 most recent `verified` citizen reports.

#### FR-6. Earthquake archive at `/gempa`

- Provide a filter bar for `min_magnitude`, `source_type`, and region text search.
- Render matching earthquakes in a paginated table or card list.
- Provide a detail page or modal for each earthquake that displays a mini Leaflet epicenter map and any linked `verified` citizen reports.

#### FR-7. 3-day weather forecast at `/cuaca`

- Display 10 to 15 popular village or city shortcut buttons that load the forecast in one click.
- Provide a 4-level cascading dropdown for Province, Regency or City, District, and Village powered by Alpine.js and Fetch API calling `/api/v1/regions/{level}`.
- Display current weather and 3-day forecast cards with official BMKG SVG weather icons, temperature in degrees Celsius, humidity percentage, and wind speed and direction.
- Render a 3-day temperature trend line chart with Chart.js.
- Show a `"Simpan ke Wilayah Pantauan"` button for authenticated users so they can save the selected `adm4` location to their watched locations.

#### FR-8. Nowcast alerts at `/peringatan-dini`

- Provide filters for province and active status.
- Render nowcast alert cards showing the title, published timestamp, affected districts, and an external link to the BMKG source URL.

#### FR-9. Verified citizen report feed at `/laporan`

- Display only citizen reports with `status = verified`.
- Provide filters for `category` and `severity`.
- Display a `"Kirim Laporan Kondisi"` button that opens `/laporan/buat` for authenticated users and redirects guests to `/login`.

#### FR-10. Authentication pages at `/login` and `/register`

- Provide Laravel Breeze registration, login, and logout flows styled to match Siagatara.
- Assign `role = user` to new accounts by default.

### 4.3 Watched locations

#### FR-11. Watched location quota and management at `/pantauan`

- Authenticated users and admins can create, view, refresh, and delete their own watched locations on `/pantauan`.
- The backend must enforce a hard limit of 5 watched locations per user account and reject a 6th creation attempt with a validation error on both web and API routes.
- The page header must display the current quota counter in `"X / 5 Lokasi"` format and a `"+ Tambah Wilayah Pantauan"` button. That button opens a form with the 4-level `adm4` dropdown and a custom `label` field such as Rumah or Kampus.

#### FR-12. Per-location weather cache and refresh

- Each watched location stores its latest BMKG 3-day weather response in `weather_cache_json` and records the timestamp in `weather_synced_at`.
- Each location card displays the custom label, village through province name, current temperature, BMKG weather SVG icon, a `"Sync Now"` button to refresh that location's weather forecast, and a delete button.

#### FR-13. Earthquake proximity detection via Haversine

- The backend computes the great-circle distance in kilometers between each watched location and the latest earthquake epicenter with the Haversine formula.
- Each location card displays the distance to the latest earthquake in kilometers.
- If the computed distance is under 150 km, the card must display the `"Dekat Episenter (< 150 km)"` badge.

#### FR-14. Automatic nowcast alert matching

- For every watched location, the backend checks active `weather_alerts` rows where `is_active = true` and either `province` or `description` matches the watched location's `province` or `district`.
- If at least one active nowcast alert matches, the location card must display the `"Waspada Cuaca"` badge.

### 4.4 Citizen reports and moderation

#### FR-15. Citizen report creation at `/laporan/buat`

- Authenticated users and admins can submit a citizen report with `category`, `severity`, `location_name`, `latitude`, `longitude`, `description`, and optional links to `earthquake_id` or `weather_alert_id`.
- The form provides optional dropdowns of active earthquakes and active nowcast alerts so the user can link a report to an official BMKG record.
- Allowed `category` values are `gempa`, `banjir`, `angin_kencang`, `hujan_ekstrem`, and `longsor`.
- Allowed `severity` values are `rendah`, `sedang`, and `tinggi`.
- The form embeds an interactive Leaflet Pin Picker so the user clicks the map to set `latitude` and `longitude`.
- The form must not accept image or file uploads.
- New reports always start with `status = pending`.

#### FR-16. Report ownership, lock rules, and rate limit

- Users view all of their submitted reports on `/laporan-saya` along with each report's `status` and `admin_note`.
- Users may edit or delete their own report only while `status` is `pending`. Once an admin moves a report to `verified`, `rejected`, or `resolved`, the UI hides edit and delete actions and the server rejects update or delete requests with HTTP 403.
- Laravel Rate Limiter must limit every user to at most 5 citizen report submissions per hour across both `/laporan/buat` and `POST /api/v1/reports`. Exceeding the limit returns HTTP 429.

#### FR-17. Admin report moderation at `/admin/laporan`

- Admins view citizen reports grouped by status tabs: `pending`, `verified`, `rejected`, and `resolved`.
- Each item shows full report details, a mini Leaflet map of the reported pin, an `admin_note` text field, and quick actions `"Verifikasi"`, `"Tolak"`, and `"Tandai Selesai"`.
- Allowed status transitions are `pending` to `verified`, `pending` to `rejected`, and `verified` to `resolved`.
- When an admin moderates a report, the backend sets `verified_by` to the admin's user ID, sets `verified_at` to the current timestamp, and saves `admin_note`.
- Only reports with `status = verified` appear on the public feed `/laporan`, the home map Layer 2, and `GET /api/v1/reports`.

### 4.5 Personal API tokens

#### FR-18. Sanctum Bearer token management at `/profile/api-tokens`

- Authenticated users and admins can create a Laravel Sanctum personal access token by submitting a token name.
- After creation, the page displays the full plain-text token once in a copyable box.
- The page lists active tokens by name and creation or last-used date, provides a revoke button for each token, and links to `/docs/api`.

### 4.6 Admin analytics, audit logs, and user management

#### FR-19. Admin analytics dashboard at `/admin/dashboard`

- The page header includes a `"Sync All BMKG"` button that shows a loading spinner while running and displays a sync result summary on completion, plus an optional `"Export CSV"` button when the bonus CSV feature ships.
- Display 4 KPI cards:
  1. Total archived earthquakes.
  2. Active nowcast alerts.
  3. Citizen reports split into `pending` count and `verified` count.
  4. BMKG sync success rate as a percentage calculated from `sync_logs`.
- Render 3 Chart.js charts backed by `/api/v1/stats/summary`:
  1. Bar chart showing earthquake distribution across magnitude buckets `< 4.0`, `4.0 to 4.9`, `5.0 to 5.9`, and `>= 6.0`.
  2. Doughnut chart showing citizen reports grouped by `category` and verification status.
  3. Line chart showing daily earthquake and citizen report counts over the last 7 to 14 days.

#### FR-20. Sync audit logs at `/admin/sync-logs`

- Display a paginated table of `sync_logs` rows ordered by newest first.
- Show `source`, `triggered_by`, `status` badge for `success` or `failed`, `records_synced`, `http_status`, `duration_ms`, `error_message`, and `created_at`.

#### FR-21. User role management at `/admin/users`

- Display a table of registered users with name, email, current `role`, and registration date.
- Provide an action to switch a user's role between `user` and `admin`.

## 5. Data model

Siagatara uses 6 core MySQL tables plus Laravel Sanctum's default `personal_access_tokens` table. Database migrations must run without error on both local XAMPP MySQL and production TiDB Cloud Starter. Because Render Free Tier wipes local disk storage on container restart, `citizen_reports` stores no file paths or binary uploads.

Table relationships:

- One user owns 0 to 5 `watched_locations`.
- One user submits 0 or many `citizen_reports` via `user_id`.
- One admin verifies 0 or many `citizen_reports` via `verified_by`.
- One earthquake has an optional link to 0 or many `citizen_reports` via `earthquake_id`.
- One nowcast alert has an optional link to 0 or many `citizen_reports` via `weather_alert_id`.

### `users`

| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary key | Auto-increment user ID |
| `name` | `string` | Not null | Display name |
| `email` | `string` | Unique, not null | Login email |
| `password` | `string` | Not null | Hashed password |
| `role` | `enum` | Not null, default `user` | Allowed values: `admin`, `user` |
| `created_at`, `updated_at` | `timestamp` | Laravel timestamps | Standard audit timestamps |

### `earthquakes`

| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary key | Auto-increment earthquake ID |
| `event_hash` | `string` | Unique, not null | Deduplication hash per BMKG earthquake |
| `occurred_at` | `datetime` | Not null | Earthquake timestamp |
| `magnitude` | `decimal` | Not null | Earthquake magnitude |
| `depth_km` | `integer` | Not null | Epicenter depth in kilometers |
| `latitude` | `decimal` | Not null | Epicenter latitude |
| `longitude` | `decimal` | Not null | Epicenter longitude |
| `region` | `string` | Not null | BMKG region text |
| `potential` | `string` | Nullable | Tsunami potential text from BMKG |
| `felt_mmi` | `string` | Nullable | MMI felt intensity text from BMKG |
| `source_type` | `enum` | Not null | Allowed values: `auto`, `terkini`, `dirasakan` |
| `synced_at` | `timestamp` | Not null | Last sync timestamp |

### `weather_alerts`

| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary key | Auto-increment alert ID |
| `alert_hash` | `string` | Unique, not null | Deduplication hash per RSS entry |
| `title` | `string` | Not null | Alert title from BMKG RSS |
| `province` | `string` | Not null | Province parsed from alert |
| `description` | `text` | Not null | Alert details and affected districts |
| `source_url` | `string` | Not null | BMKG alert detail link |
| `published_at` | `datetime` | Not null | RSS publication timestamp |
| `is_active` | `boolean` | Not null, default `true` | Marks active nowcast alerts |
| `synced_at` | `timestamp` | Not null | Last sync timestamp |

### `watched_locations`

| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary key | Auto-increment location ID |
| `user_id` | `bigint unsigned` | Foreign key to `users.id` | Maximum 5 rows per user |
| `label` | `string` | Not null | Custom label such as Rumah or Kampus |
| `adm4_code` | `string` | Not null | BMKG and `wilayah.id` village code |
| `province` | `string` | Not null | Province name |
| `regency` | `string` | Not null | Regency or city name |
| `district` | `string` | Not null | District name used in nowcast matching |
| `village` | `string` | Not null | Village name |
| `latitude` | `decimal` | Not null | Location latitude for Haversine check |
| `longitude` | `decimal` | Not null | Location longitude for Haversine check |
| `weather_cache_json` | `json` | Nullable | Cached BMKG 3-day forecast payload |
| `weather_synced_at` | `timestamp` | Nullable | Timestamp of last forecast fetch |

### `citizen_reports`

| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary key | Auto-increment report ID |
| `user_id` | `bigint unsigned` | Foreign key to `users.id` | Submitting user ID |
| `earthquake_id` | `bigint unsigned` | Foreign key to `earthquakes.id`, nullable | Optional link to a BMKG earthquake |
| `weather_alert_id` | `bigint unsigned` | Foreign key to `weather_alerts.id`, nullable | Optional link to a BMKG nowcast alert |
| `category` | `enum` | Not null | Allowed values: `gempa`, `banjir`, `angin_kencang`, `hujan_ekstrem`, `longsor` |
| `severity` | `enum` | Not null | Allowed values: `rendah`, `sedang`, `tinggi` |
| `location_name` | `string` | Not null | Human-readable location description |
| `latitude` | `decimal` | Not null | Pin Picker latitude |
| `longitude` | `decimal` | Not null | Pin Picker longitude |
| `description` | `text` | Not null | Citizen field condition details |
| `status` | `enum` | Not null, default `pending` | Allowed values: `pending`, `verified`, `rejected`, `resolved` |
| `verified_by` | `bigint unsigned` | Foreign key to `users.id`, nullable | Moderating admin ID |
| `admin_note` | `text` | Nullable | Moderation note shown to the submitting user |
| `verified_at` | `timestamp` | Nullable | Moderation timestamp |

### `sync_logs`

| Column | Type | Constraints | Notes |
| :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | Primary key | Auto-increment log ID |
| `source` | `enum` | Not null | Allowed values: `bmkg_gempa`, `bmkg_nowcast`, `bmkg_cuaca` |
| `triggered_by` | `enum` | Not null | Allowed values: `system`, `user`, `admin`, `artisan` |
| `status` | `enum` | Not null | Allowed values: `success`, `failed` |
| `records_synced` | `integer` | Not null, default `0` | Number of rows created or updated |
| `http_status` | `integer` | Nullable | Upstream HTTP status code |
| `duration_ms` | `integer` | Not null | Sync execution time in milliseconds |
| `error_message` | `text` | Nullable | Failure reason when `status = failed` |
| `created_at` | `timestamp` | Not null | Log creation timestamp |

## 6. Internal REST API and documentation

Siagatara exposes 14 JSON endpoints under `/api/v1`. `dedoc/scramble` generates live interactive OpenAPI documentation at `/docs/api`. In `AppServiceProvider`, define `Gate::define('viewApiDocs', fn (?User $user) => true);` so `/docs/api` stays open to guests in production. The API description in `/docs/api` must credit BMKG as the official weather and earthquake data source.

| Method | Endpoint | Auth | Behavior and parameters |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/login` | Public | Authenticates email and password and returns a Laravel Sanctum Bearer token. |
| `POST` | `/api/v1/auth/logout` | Sanctum | Revokes the caller's active Bearer token. |
| `GET` | `/api/v1/earthquakes` | Public | Returns a paginated earthquake archive. Supports `min_magnitude`, `source_type`, and `search` query filters. |
| `GET` | `/api/v1/earthquakes/{id}` | Public | Returns one earthquake record with its linked `verified` citizen reports. |
| `GET` | `/api/v1/weather-alerts` | Public | Returns nowcast alerts. Supports `active_only` and `province` query filters. |
| `GET` | `/api/v1/weather/{adm4}` | Public | Returns the 3-day BMKG weather forecast for `{adm4}` using smart cache. |
| `GET` | `/api/v1/regions/{level}` | Public | Proxies `wilayah.id` region data with a 24-hour cache for cascading dropdowns. |
| `GET` | `/api/v1/reports` | Public | Returns `verified` citizen reports for the public feed and map Layer 2. |
| `GET` | `/api/v1/stats/summary` | Public | Returns KPI totals and chart series that Chart.js renders on `/admin/dashboard`. |
| `GET` | `/api/v1/watched-locations` | Sanctum | Returns the authenticated user's watched locations with computed earthquake distance in kilometers and active nowcast status. |
| `POST` | `/api/v1/watched-locations` | Sanctum | Creates a watched location for the authenticated user and rejects requests that exceed 5 locations. |
| `DELETE` | `/api/v1/watched-locations/{id}` | Sanctum | Deletes a watched location that belongs to the authenticated user. |
| `POST` | `/api/v1/reports` | Sanctum | Submits a citizen report under the 5-reports-per-hour per-user rate limit. |
| `POST` | `/api/v1/admin/sync` | Sanctum, Admin | Triggers a BMKG sync and returns a `sync_logs` summary payload. |

## 7. User interface and route inventory

All UI copy, labels, badges, and status messages use Bahasa Indonesia. Every page shares a consistent footer displaying BMKG attribution.

| Route | Access | Key UI elements and Indonesian labels |
| :--- | :--- | :--- |
| `/` | Public | Active nowcast alert ticker, latest `autogempa` card with WIB time and `"Terakhir disinkronkan: X menit lalu"`, Leaflet map with 2 toggleable layers, quick weather widget linking to `/cuaca`, preview of 5 latest verified citizen reports. |
| `/gempa` | Public | Filter bar for magnitude, source type, and region; earthquake list; detail view or modal with mini epicenter map and linked verified citizen reports. |
| `/cuaca` | Public | 10 to 15 popular shortcut buttons, 4-level cascading region dropdown, current and 3-day BMKG weather cards with SVG icons, Chart.js 3-day temperature line chart, `"Simpan ke Wilayah Pantauan"` button for signed-in users. |
| `/peringatan-dini` | Public | Province and active status filters, nowcast alert cards with title, published time, affected districts, and BMKG source link. |
| `/laporan` | Public | Category and severity filters, list of `verified` citizen reports, `"Kirim Laporan Kondisi"` button. |
| `/login`, `/register` | Public | Laravel Breeze authentication forms styled with the Siagatara visual theme. |
| `/pantauan` | User, Admin | `"X / 5 Lokasi"` quota counter, `"+ Tambah Wilayah Pantauan"` button, grid of up to 5 cards with weather icon and temperature, `"Waspada Cuaca"` badge, distance in kilometers to the latest earthquake, `"Dekat Episenter (< 150 km)"` badge, `"Sync Now"` button, and delete button. |
| `/laporan-saya`, `/laporan/buat` | User, Admin | User report table with status badge and `admin_note`, edit and delete controls enabled only when `status = pending`, create and edit form with Leaflet Pin Picker and optional earthquake or nowcast selector. |
| `/profile/api-tokens` | User, Admin | Token name input, one-time copy box for each new Bearer token, active token table with revoke button, link to `/docs/api`. |
| `/admin/dashboard` | Admin | `"Sync All BMKG"` button with spinner and result summary, optional `"Export CSV"` button, 4 KPI cards, 3 Chart.js charts. |
| `/admin/laporan` | Admin | Status tabs for `pending`, `verified`, `rejected`, and `resolved`; report details with mini map; `admin_note` input; `"Verifikasi"`, `"Tolak"`, and `"Tandai Selesai"` buttons. |
| `/admin/sync-logs` | Admin | Paginated `sync_logs` audit table showing source, trigger, status badge, record count, HTTP status, duration in milliseconds, and error text. |
| `/admin/users` | Admin | Registered user table with `user` and `admin` role toggle. |

## 8. Non-functional requirements

### Reliability and fallback

- Every outbound BMKG request must time out after 8 seconds and retry up to 2 times with a 300-millisecond interval.
- Upstream BMKG downtime must never break page loads on `/`, `/gempa`, `/cuaca`, `/peringatan-dini`, or `/pantauan` when cached MySQL records exist.
- Every sync failure must leave an inspectable row in `sync_logs`.

### Security and abuse prevention

- Web authentication uses Laravel Breeze sessions with `SESSION_SECURE_COOKIE=true` in production.
- API authentication uses Laravel Sanctum Bearer tokens.
- Admin web routes under `/admin/*` and `POST /api/v1/admin/sync` must enforce `role = admin` middleware and return HTTP 403 for non-admin accounts.
- Watched location mutations and `pending` citizen report edits or deletions must verify record ownership against the authenticated user ID.
- Citizen report submission must enforce a rate limit of 5 requests per hour per user.
- Database traffic to TiDB Cloud Starter must use TLS verified through `MYSQL_ATTR_SSL_CA` in `config/database.php`.

### Performance and caching

- `RegionProxyController` caches `wilayah.id` responses for 24 hours to cut repeated cascading dropdown lookups.
- `BmkgSyncService` caches BMKG earthquake and nowcast feeds in MySQL for 5 to 15 minutes and `adm4` weather forecasts for 1 to 3 hours.
- Render Free Tier puts idle containers to sleep after 15 minutes of inactivity. Plan for cold-start wakeups before live demos.

### Hosting budget and compliance

- Total production infrastructure cost must remain Rp 0 on Render Free Docker Web Service and TiDB Cloud Starter without entering a credit card.
- Every HTML page footer and `/docs/api` documentation description must credit BMKG as the data source.

## 9. Delivery plan

| Day | Focus | Verifiable output |
| :--- | :--- | :--- |
| Day 1 | Foundation and sync backend | Install Laravel 12, Breeze Blade, Sanctum, and Scramble. Run all 6 migrations and seed the admin account, demo user account, and 10 to 15 location shortcuts. Verify `BmkgSyncService`, `RegionProxyController`, and `php artisan siagatara:sync-bmkg` against live BMKG and `wilayah.id` endpoints. |
| Day 2 | Public portal and visualizations | Build `/`, `/gempa`, `/cuaca`, `/peringatan-dini`, and `/laporan`. Wire the 2-layer Leaflet map, the 4-level `adm4` dropdown, the Chart.js temperature chart, and the BMKG footer attribution. |
| Day 3 | Multi-role workflows | Build `/pantauan` with the 5-location quota, Haversine distance check, nowcast matching, and `"Sync Now"`. Build `/laporan-saya` and `/laporan/buat` with the Leaflet Pin Picker, the `pending` edit lock, and the 5-per-hour rate limit. Build `/admin/laporan` and `/profile/api-tokens`. |
| Day 4 | REST API, admin analytics, and deployment | Verify all 14 `/api/v1` endpoints and `/docs/api`. Build `/admin/dashboard` with 4 KPI cards and 3 Chart.js charts, `/admin/sync-logs`, `/admin/users`, and the optional CSV export. Deploy the application to Render and TiDB Cloud Starter. |
| Day 5 | Buffer, verification, and demo prep | Run end-to-end checks on the live Render URL, verify upstream API failure fallback, polish the responsive layout, and rehearse the demo walkthrough. |

## 10. Production deployment and acceptance checklist

Before marking the release complete, verify each item below on the live production URL:

1. Build the container image from `Dockerfile` with PHP 8.2, extensions `pdo_mysql`, `xml`, `mbstring`, and `curl`, Composer, and Node to compile Vite assets with `npm run build`.
2. Configure the container entrypoint script to run `php artisan migrate --force`, `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache` on startup.
3. Connect Laravel to a free TiDB Cloud Starter cluster on port `4000` with the TLS CA certificate configured via `MYSQL_ATTR_SSL_CA` in `config/database.php`.
4. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<app>.onrender.com`, and `SESSION_SECURE_COOKIE=true` in Render. Configure `trustProxies(at: '*')` in `bootstrap/app.php` so pagination, Breeze redirects, and Scramble URLs always use `https://`.
5. Confirm `/docs/api` loads without login in production via `Gate::define('viewApiDocs', fn (?User $user) => true);` in `AppServiceProvider` and displays BMKG source attribution.
6. Confirm every web page footer displays BMKG attribution and no page requests `.mmi.jpg` from BMKG.
7. Before a live presentation, open the Render URL at least 1 minute early to wake the container from 15-minute idle sleep, and run `"Sync All BMKG"` once so earthquake and nowcast data are current.
