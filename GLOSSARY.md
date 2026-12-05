# Siagatara

Siagatara is an Indonesian disaster and weather monitoring portal combining official BMKG seismic and meteorological advisories with moderated citizen field reports and personal location tracking.

## Language

### Seismic & Weather Telemetry

**Earthquake**:
A seismic event published by BMKG with an epicenter, magnitude, depth, occurrence time, and optional tsunami potential or felt intensity scale.
_Avoid_: Quake, tremor, seismic record

**Latest Earthquake**:
The most recently occurred BMKG earthquake across all official feeds (preferring the headline feed on a timestamp tie), serving as the reference point for epicenter proximity checks.
_Avoid_: Recent quake, last earthquake

**Highlight Earthquake**:
The earthquake showcased on the home bulletin, drawn from the most recent entry in BMKG's headline earthquake feed.
_Avoid_: Featured quake, main earthquake

**Nowcast Alert**:
An active or archived severe-weather early warning (*Peringatan Dini Cuaca*) issued by BMKG covering affected districts within a canonical Indonesian province.
_Avoid_: Weather warning, storm alert, early warning

**Weather Forecast**:
A three-day, three-hourly meteorological outlook issued by BMKG for a single village or urban ward.
_Avoid_: Weather report, climate forecast

### Geography & Monitoring

**Administrative Region**:
An official Indonesian territorial unit in the four-level hierarchy of Province, Regency or City, District, and Village or Urban Ward, identified by its standard administrative code (up to ADM4).
_Avoid_: Area, zone, territory

**Popular Location**:
A curated, pre-verified Indonesian village shortcut offered for one-click weather lookup.
_Avoid_: Shortcut city, preset location, featured location

**Watched Location**:
A user's personal monitored slot (*Wilayah Pantauan*) tied to a unique village (at most five per account) with a custom label, local weather outlook, epicenter proximity status, and nowcast match status.
_Avoid_: Saved location, favorite place, bookmark

**Epicenter Proximity**:
The great-circle distance in kilometers between a watched location and the latest earthquake; distances under 150 km qualify as near the epicenter (*Dekat Episenter*).
_Avoid_: Quake radius, danger zone

### Citizen Reporting & Moderation

**Citizen Report**:
A field condition submission (*Laporan Warga*) authored by an authenticated user describing an observed hazard with a category, severity, narrative, field location, and optional link to an official earthquake or nowcast alert.
_Avoid_: Incident, post, feedback, tip

**Field Location**:
A free-text place description paired with map pin coordinates placed directly on a map for a citizen report, independent of official administrative region codes.
_Avoid_: Report address, pinned region

### Operations

**Sync Audit**:
A permanent operational record of a single synchronization attempt against an official BMKG feed, capturing the feed, initiating actor, outcome, record count, duration, and any failure reason.
_Avoid_: Fetch log, job history
