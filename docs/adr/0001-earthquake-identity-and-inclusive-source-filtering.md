# Earthquake Identity and Inclusive Source Filtering

Status: accepted

BMKG publishes overlapping earthquakes across three separate JSON feeds (`gempaterkini`, `gempadirasakan`, and `autogempa`). For example, the latest headline earthquake frequently appears simultaneously in `autogempa` and `gempadirasakan` or `gempaterkini`.

We hash `(occurred_at UTC, normalized latitude, normalized longitude)` as `event_hash` so BMKG revisions to magnitude, tsunami potential, or MMI intensity update the existing record rather than duplicating it. `BmkgSyncService` syncs feeds in order `terkini → dirasakan → auto` while preserving non-null `potential` and `felt_mmi` across upserts, and persists any sub-feeds that succeed while logging a single aggregated `bmkg_gempa` `sync_logs` entry marked `failed` if any sub-feed fails.

Historical `autogempa` rows keep `source_type = auto` (the home highlight selects the newest `auto` record by `occurred_at`). Because owning `source_type = auto` would otherwise hide the newest earthquake from felt or M >= 5.0 filters, querying `source_type=dirasakan` matches `source_type = 'dirasakan' OR felt_mmi IS NOT NULL`, and `source_type=terkini` matches `source_type = 'terkini' OR (source_type = 'auto' AND magnitude >= 5.0)`.

## Considered Options

- **Including `magnitude` in `event_hash`**: Rejected because BMKG occasionally revises preliminary magnitude estimates, which would create duplicate earthquake rows and orphan linked citizen reports.
- **Strict `source_type = ?` filtering or demoting old `auto` rows**: Rejected because the newest felt or major earthquake would vanish from filtered archive views while it occupies `autogempa`, and demoting old `auto` rows requires tracking multi-source membership in a join table unnecessary for MVP.
