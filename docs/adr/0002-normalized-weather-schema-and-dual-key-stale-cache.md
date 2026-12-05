# Normalized Weather Schema and Dual-Key Stale Cache

Status: accepted

BMKG's `prakiraan-cuaca` endpoint returns deeply nested day arrays (`data[0].cuaca[][]`), single-letter metric keys (`t`, `hu`, `ws`, `wd`, `tcc`, `tp`), and unescaped spaces in SVG icon URLs. Passing that raw payload through would couple Blade templates, Chart.js, Scramble OpenAPI schemas, and `watched_locations.weather_cache_json` to unstable upstream quirks.

We normalize BMKG weather responses once inside `WeatherForecastService` (invoked by `BmkgSyncService`) into a typed Siagatara schema (`location`, `current` recomputed dynamically relative to `now()` in UTC/location timezone on every read, daily summaries in `days[]` with 3-hourly `forecasts[]`, URL-encoded `icon_url`, `synced_at`, and `is_stale`) and persist that same schema in both the cache store and `watched_locations.weather_cache_json`.

To survive upstream BMKG outages without thundering-herd retries, `adm4` forecasts use dual cache keys (2-hour fresh TTL + 30-day stale fallback copy), and lazy auto-sync for earthquakes and nowcast alerts combines a 10-minute fresh TTL, a 2-minute failure cooldown, and a 30-second non-blocking cache lock (explicit `admin` and `artisan` syncs bypass cooldowns).

## Considered Options

- **Raw BMKG JSON passthrough**: Rejected because Scramble cannot infer clear OpenAPI schemas from cryptic keys, unescaped spaces break SVG `<img>` rendering in strict browsers, and `cuaca[0][0]` grows stale during the 2-hour cache window.
- **Single cache key with no failure cooldown**: Rejected because an expired key disappears completely during a BMKG outage and repeated public requests would stall on 8-second retry loops while flooding `sync_logs`.
