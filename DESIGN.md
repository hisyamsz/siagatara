---
name: Siagatara
description: Authoritative Indonesian climatology, seismic, and verified citizen hazard bulletin built on official BMKG telemetry.
colors:
  bg-canvas: "#F4F5F2"
  bg-surface: "#FFFFFF"
  bg-subtle: "#ECEFE9"
  bg-map-sea: "#D7E2DF"
  bg-map-land: "#E7EAE1"
  shell-dark: "#16212A"
  shell-dark-elevated: "#22323F"
  border-hairline: "#CFD6D2"
  border-strong: "#8E9BA1"
  border-dark: "#2F4250"
  text-primary: "#16212A"
  text-secondary: "#475866"
  text-on-dark: "#F4F5F2"
  text-on-dark-muted: "#B4C4CF"
  brand-primary: "#1B5675"
  brand-primary-tint: "#E4EFF5"
  semantic-seismic: "#C93524"
  semantic-seismic-tint: "#FCECE9"
  semantic-seismic-ink: "#9E2416"
  semantic-nowcast: "#A8620B"
  semantic-nowcast-bg: "#FEF4E2"
  semantic-nowcast-ink: "#7A4404"
  semantic-nowcast-border: "#D89634"
  semantic-verified: "#1B6B46"
  semantic-verified-tint: "#E7F4ED"
  semantic-verified-ink: "#145336"
  semantic-citizen: "#384B96"
  semantic-citizen-tint: "#EBEEF9"
typography:
  display:
    fontFamily: "JetBrains Mono, ui-monospace, SFMono-Regular, monospace"
    fontSize: "32px"
    fontWeight: 600
    lineHeight: "36px"
    letterSpacing: "-0.02em"
    fontFeature: "\"tnum\" 1, \"zero\" 1"
  headline:
    fontFamily: "Inter, system-ui, -apple-system, sans-serif"
    fontSize: "20px"
    fontWeight: 600
    lineHeight: "28px"
    letterSpacing: "-0.015em"
  title:
    fontFamily: "Inter, system-ui, -apple-system, sans-serif"
    fontSize: "15px"
    fontWeight: 600
    lineHeight: "22px"
    letterSpacing: "-0.005em"
  body:
    fontFamily: "Inter, system-ui, -apple-system, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: "22px"
    letterSpacing: "0em"
  label:
    fontFamily: "Inter, system-ui, -apple-system, sans-serif"
    fontSize: "13px"
    fontWeight: 600
    lineHeight: "18px"
    letterSpacing: "0em"
  telemetry:
    fontFamily: "JetBrains Mono, ui-monospace, SFMono-Regular, monospace"
    fontSize: "11px"
    fontWeight: 500
    lineHeight: "16px"
    letterSpacing: "0.02em"
    fontFeature: "\"tnum\" 1, \"zero\" 1"
rounded:
  none: "0px"
  sm: "4px"
  md: "8px"
  full: "999px"
spacing:
  1: "4px"
  2: "8px"
  3: "12px"
  4: "16px"
  5: "20px"
  6: "24px"
  8: "32px"
components:
  button-primary:
    backgroundColor: "{colors.brand-primary}"
    textColor: "{colors.text-on-dark}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "10px 16px"
    height: "36px"
  button-primary-hover:
    backgroundColor: "{colors.shell-dark-elevated}"
    textColor: "{colors.text-on-dark}"
  button-danger:
    backgroundColor: "{colors.semantic-seismic}"
    textColor: "{colors.bg-surface}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "10px 16px"
    height: "36px"
  button-danger-hover:
    backgroundColor: "{colors.semantic-seismic-ink}"
    textColor: "{colors.bg-surface}"
  button-secondary:
    backgroundColor: "{colors.bg-surface}"
    textColor: "{colors.text-primary}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "10px 16px"
    height: "36px"
  alert-nowcast-ticker:
    backgroundColor: "{colors.semantic-nowcast-bg}"
    textColor: "{colors.semantic-nowcast-ink}"
    typography: "{typography.label}"
    rounded: "{rounded.none}"
    padding: "10px 24px"
  badge-dekat-episenter:
    backgroundColor: "{colors.semantic-seismic-tint}"
    textColor: "{colors.semantic-seismic-ink}"
    typography: "{typography.telemetry}"
    rounded: "{rounded.sm}"
    padding: "4px 8px"
  badge-waspada-cuaca:
    backgroundColor: "{colors.semantic-nowcast-bg}"
    textColor: "{colors.semantic-nowcast-ink}"
    typography: "{typography.telemetry}"
    rounded: "{rounded.sm}"
    padding: "4px 8px"
  badge-verified:
    backgroundColor: "{colors.semantic-verified-tint}"
    textColor: "{colors.semantic-verified-ink}"
    typography: "{typography.telemetry}"
    rounded: "{rounded.sm}"
    padding: "4px 8px"
  card-autogempa:
    backgroundColor: "{colors.bg-surface}"
    textColor: "{colors.text-primary}"
    rounded: "{rounded.md}"
    padding: "16px"
  input-field:
    backgroundColor: "{colors.bg-surface}"
    textColor: "{colors.text-primary}"
    typography: "{typography.label}"
    rounded: "{rounded.sm}"
    padding: "8px 12px"
    height: "36px"
  shell-footer-bmkg:
    backgroundColor: "{colors.bg-subtle}"
    textColor: "{colors.text-secondary}"
    typography: "{typography.telemetry}"
    rounded: "{rounded.none}"
    padding: "12px 24px"
---

# Design System: Siagatara

## Overview

**Creative North Star: "Buletin Klimatologi Nusantara"**

Siagatara is an authoritative Indonesian climatology and seismic bulletin made live. Built in Operate mode for urgent mobile-first checks during earthquakes or extreme storms and structured desktop monitoring across public, citizen, and admin roles, every magnitude figure, `adm4` forecast, WIB timestamp, freshness stamp, and moderation status reads with the quiet precision of a printed meteorological survey instrument. Surfaces stay calm and light on archival cool-paper grounds so that official BMKG hazard alerts and verified citizen field reports register immediately, even outdoors on a phone screen with glare.

The visual world explicitly rejects dark neon command-center aesthetics and generic blue government SaaS templates. Rather than glowing cards or decorative gradients, hierarchy comes from disciplined typographic contrast, crisp 1px surveying hairline borders, dominant cartographic space, and non-overlapping domain inks that keep official BMKG telemetry visually unmistakable from community-submitted reports.

**Key Characteristics:**
- Archival cool-paper ground (`#F4F5F2`) paired with pure white data sheets (`#FFFFFF`) and a deep graphite-slate navigation shell (`#16212A`).
- Non-overlapping semantic inks separating seismic vermilion (`#C93524`), nowcast amber (`#A8620B`), verified forest (`#1B6B46`), and citizen report indigo (`#384B96`).
- Fixed 5-step operational typography pairing `Inter` (400/600, never heavier) with `JetBrains Mono` strictly for magnitudes, coordinates, WIB timestamps, `adm4` codes, and sync logs.
- Dual non-color state encoding across every badge, severity pill, and map marker using authored inline vector icons and explicit Bahasa Indonesia labels.
- Flat-by-default elevation bounded by 1px hairline borders (`#CFD6D2`), reserving a single soft drop shadow exclusively for floating Leaflet map popups and Pin Picker tooltips.

## Colors

A daylight-legible cartographic palette built on cool archival paper and graphite ink, accented by four mutually exclusive operational domain hues.

### Primary
- **Bathymetric Slate-Blue** (`#1B5675`): Primary interactive action color for non-emergency commitments (`+ Tambah Wilayah Pantauan`, `Sync All BMKG`, `Simpan Lokasi`), active temperature readouts, inline links (`Lihat Semua`), and API route references (`/docs/api`).
- **Bathymetric Tint** (`#E4EFF5`): Soft cool wash for secondary interactive pills (`Cek adm4`, `Sync Now`), selected moderation queue cards, and the active `4 · Kelurahan / Desa (adm4)` selector.
- **Deep Graphite Shell** (`#16212A`): Navigation chrome anchor for the desktop top bar, mobile bottom tab bar, admin 220px sidebar, active primary filter pills, and current-hour weather spotlight cards.
- **Elevated Graphite** (`#22323F`): Subtle surface step inside dark shells for the live sync freshness pill (`Terakhir disinkronkan: 3 menit lalu`), role/quota status badges, active sidebar items, and primary button hover states.

### Secondary
- **Seismic Vermilion** (`#C93524`): Reserved exclusively for seismic hazards, high-magnitude `autogempa` blocks (`≥ 5.5`), high-severity alerts, and urgent citizen report submission actions (`Kirim Laporan Kondisi`).
- **Seismic Tint** (`#FCECE9`): Subtle rose-tinted badge fill for `Dekat Episenter (< 150 km)` badges, high-severity report pills (`Tinggi`), and destructive outline buttons (`Tolak`).
- **Seismic Ink** (`#9E2416`): High-contrast dark vermilion text inside seismic badges, popup telemetry lines (`M 5.6 · Kedalaman 18 km`), Haversine distance warnings (`84 km`), and danger button hover states.
- **Nowcast Amber** (`#A8620B`): Active BMKG weather warning indicator, moderate seismic markers (`4.5–5.4`), pending moderation count accents, and the mobile active tab top indicator line.
- **Nowcast Warm Wash** (`#FEF4E2`): Full-width `Alert/NowcastTicker` background and `Waspada Cuaca` / `STATUS: PENDING` badge surface.
- **Nowcast Ink** (`#7A4404`): Deep ochre text inside the nowcast ticker and amber status badges, maintaining outdoor legibility against `#FEF4E2`.
- **Nowcast Border** (`#D89634`): Crisp 1px bottom rule on the nowcast ticker and outline stroke on `Waspada Cuaca` and `STATUS: PENDING` pills.
- **Verified Forest** (`#1B6B46`): Official verification confirmation, low-magnitude (`< 4.5`) map dots, `Verifikasi` admin commit button, and high sync health percentages (`98.4%`).
- **Verified Tint** (`#E7F4ED`): Soft sage surface for `Kondisi Normal · Tidak Ada Nowcast`, `Aman`, `Rendah` severity badges, and BMKG sync success banners.
- **Verified Ink** (`#145336`): High-contrast forest ink for text and icons inside verified/safe badges and sync confirmation banners.

### Tertiary
- **Citizen Indigo** (`#384B96`): Dedicated domain ink for verified citizen field reports, distinguishing Layer 2 map toggles (`Laporan Warga Terverifikasi`), square map markers, selected report categories (`Banjir`), and citizen trend chart series from official BMKG data.
- **Citizen Tint** (`#EBEEF9`): Soft indigo surface for subtle citizen report callouts and secondary legend fills.
- **Archipelagic Sea** (`#D7E2DF`): Muted pale blue-grey water fill on Leaflet map panels so seismic rings and citizen squares stand out without visual competition.
- **Archipelagic Land** (`#E7EAE1`): Warm stone-olive landmass fill on map panels that blends naturally with the cool-paper canvas.

### Neutral
- **Archival Paper Canvas** (`#F4F5F2`): Default page background across public, citizen, and admin views.
- **Bulletin Sheet White** (`#FFFFFF`): Primary card, form panel, weather forecast card, and map popup surface.
- **Surveying Strip** (`#ECEFE9`): Tinted sub-header, telemetry metadata band (`KEDALAMAN / KOORDINAT`), inactive filter chip background, read-only Pin Picker coordinate input fill, and mandatory BMKG footer strip.
- **Surveying Hairline** (`#CFD6D2`): Default 1px structural border for cards, dividers, chart frames, and table separators.
- **Input Rule** (`#8E9BA1`): Higher-contrast 1px border for interactive text inputs, selects, textareas, and secondary outline buttons.
- **Dark Shell Rule** (`#2F4250`): 1px divider and pill outline inside `#16212A` navigation bars and admin sidebars.
- **Primary Graphite Ink** (`#16212A`): Default headings, primary labels, and body copy on light surfaces.
- **Secondary Slate Ink** (`#475866`): Supporting descriptions, sub-labels, timestamps in lists, and footer attribution text.
- **Paper On Dark** (`#F4F5F2`): Primary brand wordmark, active nav links, and button labels on dark graphite and saturated primary fills.
- **Muted Slate On Dark** (`#B4C4CF`): Inactive top-bar and sidebar navigation links and secondary sync labels on dark shells.

### Named Rules
**The Non-Overlapping Domain Ink Rule.** Each operational domain owns one ink and never borrows another: Seismic Vermilion (`#C93524`) is seismic and high-severity only, Nowcast Amber (`#A8620B`) is weather warning and pending state only, Verified Forest (`#1B6B46`) is verified/safe confirmation only, and Citizen Indigo (`#384B96`) is citizen report provenance only.

**The Dual-Encoding Rule.** Color never carries hazard or verification meaning alone; every status badge, ticker, severity indicator, and map legend pairs its semantic ink with an authored inline vector icon and an explicit Bahasa Indonesia label.

## Typography

**Display & Telemetry Font:** `JetBrains Mono` (fallback: `ui-monospace, SFMono-Regular, monospace`)
**Heading & Body Font:** `Inter` (fallback: `system-ui, -apple-system, sans-serif`)

**Character:** Calm neo-grotesque clarity meets instrument-grade tabular precision. `Inter` carries all Bahasa Indonesia headings, navigation, form labels, and field descriptions without decorative weight exaggeration, while `JetBrains Mono` locks every hazard number, coordinate, timestamp, and `adm4` code onto fixed-width columns so rapid scanning never jitters.

### Hierarchy
- **Display / Metric Figure** (`JetBrains Mono` SemiBold 600, `32px`, line-height `36px`, letter-spacing `-0.02em`, `tnum` + `zero`): Reserved for primary operational numbers — `autogempa` magnitude (`5.6`), headline temperatures (`25°C`, `28°C`), and admin KPI counts (`148`, `98.4%`).
- **Headline** (`Inter` SemiBold 600, `20px`, line-height `28px`, letter-spacing `-0.015em`): Page titles (`Wilayah Pantauan Pribadi`, `Prakiraan Cuaca 3 Harian Tingkat Kelurahan & Desa (BMKG adm4)`, `Dashboard Analitik & Sinkronisasi BMKG`) and major panel headings.
- **Title** (`Inter` SemiBold 600, `15px`, line-height `22px`, letter-spacing `-0.005em`): Card headers (`Gempa Bumi Terbaru (BMKG)`), epicenter location titles (`48 km Barat Daya Garut, Jawa Barat`), watched location names, and report titles.
- **Body** (`Inter` Regular 400, `15px`, line-height `22px`, letter-spacing `0em`): Field report descriptions, moderation notes, and weather summaries; keep prose lines under 65–75ch in single-column panels.
- **Label / UI Control** (`Inter` SemiBold 600 / Regular 400, `13px`, line-height `18px`, letter-spacing `0em`): Buttons, form labels, dropdown text, navigation items, and alert ticker headlines.
- **Telemetry / Metadata** (`JetBrains Mono` Medium 500 / Regular 400, `11px`, line-height `16px`, letter-spacing `0.02em`, `tnum` + `zero`): WIB timestamps (`14:22 WIB`), coordinates (`7.62 LS, 107.74 BT`), `adm4` codes (`32.73.02.1001`), freshness stamps (`Terakhir disinkronkan: 3 menit lalu`), HTTP sync logs (`HTTP 200 · 312 ms`), status badges, and BMKG footer attribution.

### Named Rules
**The 600 Weight Ceiling Rule.** Never use a font weight above `600` (`SemiBold`) anywhere in the interface; emphasis comes from size contrast, dark graphite ink, and crisp hairline framing rather than heavy bolding.

**The Telemetry Monospace Rule.** Use `JetBrains Mono` strictly for numeric telemetry and machine identifiers (magnitudes, coordinates, WIB timestamps, distances, `adm4` codes, API paths, and sync logs), never for prose sentences or section headings.

**The No-Eyebrow Rule.** Never place uppercase kicker or eyebrow lines above page or card headings; begin every card and page directly with its primary Bahasa Indonesia title.

## Layout

Siagatara operates on a strict `4px` spatial grid (`4px`, `8px`, `12px`, `16px`, `20px`, `24px`, `32px`). All cards, forms, and map frames maintain tight operational density so critical hazard information fits inside the first viewport without unnecessary vertical padding.

- **Desktop Public & Citizen Shell (`1440×900` reference):** Full-width `56px` dark graphite top bar (`#16212A`) with `24px` horizontal padding, followed by the full-width edge-to-edge `Alert/NowcastTicker` when warnings are active. The main workspace uses `24px` outer padding and a `20px` gap: on `/` (Beranda), a `440px` left bulletin column (`autogempa` card, quick `adm4` weather strip, 5 latest verified reports) sits beside a dominant fluid-width 2-layer Leaflet map container (`~65%` width). Multi-card grids (`/pantauan`, `/cuaca`) use 3- or 4-column equal tracks with `16px` gutters; `/laporan/buat` splits `40%` structured form left against `60%` interactive Leaflet Pin Picker right.
- **Desktop Admin Shell (`1440×900` reference):** Fixed `220px` dark graphite left sidebar (`#16212A`) paired with a fluid main canvas (`24px` outer padding, `16px` card grid gutters). `/admin/dashboard` stacks a 4-column KPI strip above a 2-column chart row and full-width 14-day trend chart; `/admin/laporan` pairs a `380px` moderation queue list with a fluid inspection detail pane.
- **Mobile-First Layout (`390×844` reference):** Single-column flow with `16px` outer gutters and `12px` vertical stack gaps. The top bar condenses to `52px` carrying only the Siagatara mark and compact freshness pill (`Sync 3 mnt lalu` or `3 / 5 LOKASI`), anchored at the bottom by a persistent `60px` dark 4-tab bar (`Beranda`, `Cuaca`, `Pantauan`, `Laporan`) with comfortable one-handed touch targets (`≥ 44px`).

### Named Rules
**The Three-Second Viewport Rule.** On both `390×844` mobile and `1440×900` desktop, the first screen must simultaneously expose active nowcast status, the latest BMKG `autogempa` magnitude and WIB timestamp, the honest sync freshness stamp, and the dominant 2-layer map without requiring scrolling or menu expansion.

## Elevation & Depth

Siagatara is **flat-by-default**. Surfaces never float off the canvas at rest; hierarchy is constructed through crisp 1px archival hairline borders (`#CFD6D2`) and measured tonal steps from `#F4F5F2` (canvas) to `#FFFFFF` (bulletin sheet) and `#ECEFE9` (segmented metadata strips). This keeps dense telemetry tables, charts, and map overlays razor-sharp and glare-resistant.

### Shadow Vocabulary
- **Floating Map Popup** (`box-shadow: 0 6px 16px rgba(22, 33, 42, 0.12)`): Reserved strictly for floating Leaflet epicenter popups (`48 km Barat Daya Garut, Jawa Barat`) and interactive Pin Picker tooltips (`Titik Laporan Terpilih`) hovering over cartographic layers.

### Named Rules
**The Flat-By-Default Rule.** Never apply drop shadows to bulletin cards, navigation bars, KPI tiles, buttons, or modals at rest; `0 6px 16px rgba(22, 33, 42, 0.12)` is permitted exclusively on floating map popups and Pin Picker tooltips.

## Shapes

Every silhouette follows a restrained 4-step radius geometry calibrated to surveying instruments and paper bulletins:

- **Sharp Structural Edges (`0px`):** Full-width top navigation bar, mobile bottom tab bar, admin sidebar, full-width `Alert/NowcastTicker`, `Shell/FooterBMKG`, and internal horizontal card rules.
- **Tactile Controls & Tags (`4px`):** All buttons, inputs, select dropdowns, status badges (`Dekat Episenter`, `Waspada Cuaca`, `Terverifikasi`), map layer toggle chips, chart plot frames, magnitude highlight tiles, and citizen report map markers.
- **Bulletin Cards & Map Containers (`8px`):** `Card/Autogempa`, watched location cards, 3-day weather cards, admin KPI tiles, form panels, dominant Leaflet map frames, and floating map popups.
- **Circular Epicenter Geometry (`999px`):** Official BMKG earthquake epicenter dots and translucent seismic radius rings on Leaflet maps and legends.

### Named Rules
**The Geometric Source Separation Rule.** Official BMKG earthquake markers are always circular (`999px`) while verified citizen report markers are always crisp rounded squares (`4px`), ensuring immediate source distinction even in greyscale or low-glare conditions. Never add decorative left-border accent stripes to rounded cards.

## Components

Every component shares one Bahasa Indonesia operational vocabulary across guest, registered user, and admin roles, with crisp 1px borders and fast `120ms–180ms` color transitions (`cubic-bezier(0.2, 0, 0, 1)`).

### Buttons
Decisive, compact controls (`36px` standard height, `4px` radius, `Inter` SemiBold `13px`) that never wrap labels or use soft shadows.
- **Button/Primary:** Bathymetric Slate-Blue (`#1B5675`) fill with `#F4F5F2` label and `10px 16px` padding; shifts to Elevated Graphite (`#22323F`) on hover and shows a crisp 2px `#1B5675` focus ring with `2px` offset. Used for `+ Tambah Wilayah Pantauan`, `Sync All BMKG`, and `Simpan Lokasi`.
- **Button/Danger:** Seismic Vermilion (`#C93524`) fill with `#FFFFFF` label; shifts to Seismic Ink (`#9E2416`) on hover. Reserved strictly for urgent citizen report submission (`Kirim Laporan Kondisi`) and confirmed destructive actions.
- **Button/Secondary & Outline:** Pure white (`#FFFFFF`) surface with `1px solid #8E9BA1` border and `#16212A` ink (`Batal`, `Export CSV Laporan`, `Tandai Selesai`); destructive outline (`Tolak`) uses `1px solid #C93524` border and `#9E2416` text.
- **Button/Verified & Subtle:** Admin `Verifikasi` commits with Verified Forest (`#1B6B46`) fill and `#FFFFFF` ink; card-inline utilities (`Sync Now`, `Cek adm4`) use `#E4EFF5` fill with `#1B5675` text, while `Hapus` uses `#ECEFE9` with `#475866` text.

### Badges & Chips
Inline dual-encoded pills (`4px` radius, `1px` semantic border, `4px 8px` padding, `JetBrains Mono` / `Inter` `11px`–`12px` SemiBold) pairing a 12px–14px inline vector icon with explicit Bahasa Indonesia text.
- **Badge/Dekat-Episenter:** `#FCECE9` fill, `1px solid #C93524` border, `#9E2416` ink, preceded by a seismic pulse icon (`Dekat Episenter (< 150 km)`).
- **Badge/Waspada-Cuaca:** `#FEF4E2` fill, `1px solid #D89634` border, `#7A4404` ink, preceded by a warning triangle icon (`Waspada Cuaca`).
- **Badge/Verified & Aman:** `#E7F4ED` fill, `1px solid #1B6B46` border, `#145336` ink, preceded by a checkmark icon (`Kondisi Normal · Tidak Ada Nowcast`, `Aman`, `Rendah`).
- **Map Layer Toggles & Filter Chips:** Active official BMKG layer toggles and selected city shortcuts use `#16212A` fill with `#F4F5F2` ink; active citizen report toggles (`Layer 2 · Laporan Warga Terverifikasi`) and selected category chips (`Banjir`) use `#384B96` fill with `#FFFFFF` ink; inactive chips sit on `#ECEFE9` with `1px solid #CFD6D2` border.

### Cards / Containers
Structured archival data sheets (`8px` radius, `#FFFFFF` background, `1px solid #CFD6D2` border, flat elevation) subdivided by horizontal hairline rules rather than nested boxes.
- **Card/Autogempa:** Three-band segmented bulletin card (`16px` padding): top header strip (`#ECEFE9`) pairing `Gempa Bumi Terbaru (BMKG)` with monospace WIB time (`14:22 WIB`); central telemetry body pairing a `76px × 76px` `#C93524` magnitude tile (`5.6` / `MAGNITUDO` in `JetBrains Mono`) beside epicenter location, tsunami status, and MMI summary; and a `#ECEFE9` bottom grid displaying `KEDALAMAN` and `KOORDINAT` in `JetBrains Mono`.
- **Watched Location & Weather Cards:** White `#FFFFFF` containers with right-aligned `32px` `#1B5675` monospace temperatures, inline `adm4` code line, dual-encoded proximity/nowcast badges, Haversine distance strip (`#ECEFE9`), and footer row (`Sync 12 mnt lalu` + `Sync Now` / `Hapus`). Current-hour weather cards invert to `#16212A` fill with `#F4F5F2` text to anchor the 3-day grid.

### Inputs / Fields
Crisp utilitarian controls (`36px` height, `4px` radius, `8px 12px` padding, `1px solid #8E9BA1` border on `#FFFFFF`).
- **Focus State:** Border transitions to Bathymetric Slate-Blue (`#1B5675`) with a subtle `0 0 0 2px #E4EFF5` ring.
- **Read-Only Telemetry Fields:** Leaflet Pin Picker `LATITUDE` and `LONGITUDE` inputs render on `#ECEFE9` with `1px solid #CFD6D2` border and `JetBrains Mono` text to communicate map-driven values.
- **Textareas & Cascading Selects:** 4-level `wilayah.id` selects align horizontally in a 4-column grid with `12px` gaps; the active `adm4` select highlights with `#E4EFF5` tint and `#1B5675` border.

### Navigation
High-contrast `#16212A` graphite anchor chrome separating site navigation cleanly from the light archival workspace.
- **Desktop Top Bar (`56px`, `0px` radius):** Left geometric seismic pulse emblem (`#C93524`) + `Siagatara` wordmark (`#F4F5F2`); center horizontal links (`#B4C4CF` inactive, `#F4F5F2` SemiBold active, `JetBrains Mono` for `/docs/api`); right freshness pill (`#22323F` fill, `1px solid #2F4250`, monospace text), `Masuk`, and `Kirim Laporan Kondisi`.
- **Mobile Bottom Tab Bar (`60px`, `0px` radius):** Fixed 4-tab bar (`Beranda`, `Cuaca`, `Pantauan`, `Laporan`) on `#16212A`; active tab highlights with `#22323F` surface, `#F4F5F2` label, and a `2px` `#D89634` top rule.
- **Admin Sidebar (`220px`, `0px` radius):** Fixed dark `#16212A` rail with `#22323F` active row pill, inline amber count (`12`) on `Moderasi Laporan`, and hairline `#2F4250` separator above `Portal Publik (/)` and `OpenAPI · /docs/api`.

### Alert/NowcastTicker
Full-width edge-to-edge high-urgency strip (`0px` radius, `#FEF4E2` fill, `1px solid #D89634` bottom border, `10px 24px` desktop / `10px 16px` mobile padding). Leads with a solid `#A8620B` `NOWCAST AKTIF` badge containing an inline warning triangle SVG, followed by the concise Bahasa Indonesia district/province warning in `#7A4404` (`Inter` SemiBold `13px`), and right-aligned monospace WIB timestamp and active province count (`14:20 WIB · 6 Provinsi Aktif`).

### Shell/FooterBMKG
Mandatory archival provenance strip (`0px` radius, `#ECEFE9` fill, `1px solid #CFD6D2` top border, `12px 24px` padding) rendered on every public, user, and admin page. Left side displays `Sumber data resmi: BMKG (Badan Meteorologi, Klimatologi, dan Geofisika) · Data wilayah: wilayah.id` in `#475866`; right side anchors `REST API /docs/api · Siagatara v1.0` in `JetBrains Mono` `#1B5675`.

## Do's and Don'ts

### Do:
- **Do** keep all UI labels, status badges, navigation, filters, validation text, and footer copy 100% in Bahasa Indonesia.
- **Do** pair every semantic color indicator with an inline vector icon and explicit text label in accordance with The Dual-Encoding Rule.
- **Do** format all magnitudes, coordinates, Haversine distances, WIB timestamps, `adm4` codes, API routes, and HTTP sync logs in `JetBrains Mono` with tabular numerals (`tnum`).
- **Do** display the honest freshness stamp (`Terakhir disinkronkan: X menit lalu`) in the header shell and render `Shell/FooterBMKG` attributing BMKG on every screen.
- **Do** preserve circular (`999px`) markers for official BMKG earthquakes and rounded-square (`4px`) markers in Citizen Indigo (`#384B96`) for verified citizen reports on every Leaflet map.

### Don't:
- **Don't** apply drop shadows to bulletin cards, buttons, KPI tiles, or chrome bars; reserve `0 6px 16px rgba(22, 33, 42, 0.12)` strictly for floating Leaflet map popups and Pin Picker tooltips.
- **Don't** use font weights heavier than `600` (`SemiBold`), uppercase eyebrow/kicker lines above headings, or decorative left-border accent stripes on rounded cards.
- **Don't** mix domain inks — never color citizen report elements in Seismic Vermilion (`#C93524`) or official BMKG seismic alerts in Citizen Indigo (`#384B96`).
- **Don't** add photo upload fields to citizen report forms or hotlink BMKG `.mmi.jpg` shakemap images; use text + Leaflet Pin Picker coordinates and 2-layer Leaflet OpenStreetMap maps instead.
- **Don't** introduce dark neon command-center themes, glowing gradients, or unattributed mock operational statistics.
