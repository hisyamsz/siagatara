# Blueprint Final — Siagatara

**Siagatara** *(Siaga + "tara" dari Nusantara)* adalah portal web informasi kebencanaan & cuaca Indonesia sekaligus platform pelaporan kondisi lapangan warga terverifikasi berbasis **Open Data resmi BMKG**.

> **Perhatian — Atribusi Wajib BMKG**: Wajib untuk mencantumkan **BMKG (Badan Meteorologi, Klimatologi, dan Geofisika)** sebagai sumber data dan menampilkannya secara jelas pada footer seluruh halaman aplikasi serta pada deskripsi dokumentasi REST API (`/docs/api`).

---

## 1. Profil & Batasan Proyek

| Aspek | Keputusan Final |
| :--- | :--- |
| **Nama Aplikasi** | **Siagatara** |
| **Bahasa UI** | Bahasa Indonesia |
| **Skala & Target Waktu** | Individu — **3–5 hari** |
| **Lokasi Proyek Lokal** | `/home/syam/xampp/htdocs/siagatara` |
| **Stack Utama** | Laravel 12 (PHP 8.2), MySQL (XAMPP lokal), Laravel Breeze (Blade + Tailwind CSS + Alpine.js), Fetch API |
| **Stack API** | **Hybrid API** — Consume 3 layanan BMKG + `wilayah.id` sekaligus expose Internal REST API v1 (Laravel Sanctum + `dedoc/scramble` di `/docs/api`) |
| **Visualisasi** | Leaflet.js + OpenStreetMap (Peta Interaktif & Pin Picker) + Chart.js (Dashboard Analitik & Tren Suhu) |
| **Target Hosting Production** | **Gratis Rp 0** — **Render (Free Docker Web Service)** + **TiDB Cloud Starter** (kompatibel protokol MySQL, tanpa kartu kredit) |
| **Fitur Bonus Opsional** | Export Laporan ke CSV (native Laravel stream, dikerjakan jika MVP inti selesai lebih cepat) |

---

## 2. Arsitektur Sistem (Hybrid API & Resiliensi)

```mermaid
flowchart LR
    BMKG1["BMKG Gempabumi API (JSON)"] --> Sync["BmkgSyncService (Retry + Timeout + Cache)"]
    BMKG2["BMKG Prakiraan Cuaca adm4 (JSON)"] --> Sync
    BMKG3["BMKG Peringatan Dini / Nowcast (RSS XML)"] --> Sync
    WIL["wilayah.id API (JSON)"] --> Proxy["RegionProxyController (Cache 24h)"]

    Sync --> DB[("MySQL / TiDB Cloud (6 Tabel Inti)")]
    Sync --> Logs["sync_logs"]
    Proxy --> UI["Blade + Tailwind + Alpine/Fetch + Leaflet + Chart.js"]
    DB --> UI
    DB --> API["Internal REST API /api/v1 (Laravel Sanctum)"]
    API --> UI
    API --> Docs["Live Interactive API Docs (/docs/api via Scramble)"]
```

### Sumber Public API Eksternal (Terverifikasi `HTTP 200 OK`, Tanpa API Key)
1. **Data Gempabumi BMKG (JSON)**:
   - `https://data.bmkg.go.id/DataMKG/TEWS/autogempa.json` *(gempa terbaru)*
   - `https://data.bmkg.go.id/DataMKG/TEWS/gempaterkini.json` *(15 gempa M ≥ 5.0)*
   - `https://data.bmkg.go.id/DataMKG/TEWS/gempadirasakan.json` *(15 gempa dirasakan + skala MMI)*
   - *Catatan*: File gambar `.mmi.jpg` BMKG terkena `HTTP 403`, sehingga tidak di-hotlink; peta episenter dirender interaktif menggunakan **Leaflet.js + OpenStreetMap**.
2. **Data Prakiraan Cuaca 3 Harian Level Kelurahan/Desa (JSON)**:
   - `https://api.bmkg.go.id/publik/prakiraan-cuaca?adm4={kode_adm4}` *(contoh: `31.71.03.1001` — suhu, kelembapan, angin, tutupan awan, deskripsi, ikon SVG cuaca resmi BMKG)*.
3. **Peringatan Dini Cuaca / Nowcast BMKG (RSS XML)**:
   - `https://www.bmkg.go.id/alerts/nowcast/id` *(di-parse dengan `simplexml_load_string()` untuk mengambil judul peringatan, provinsi, kecamatan terdampak, dan waktu terbit)*.
4. **Pemilih Wilayah Indonesia (JSON)**:
   - `https://wilayah.id/api/provinces.json`, `/regencies/{code}.json`, `/districts/{code}.json`, `/villages/{code}.json` *(format kode 100% cocok dengan `adm4` BMKG; dipanggil melalui proxy Laravel + cache 24 jam + 10–15 shortcut lokasi populer)*.

### Strategi Sinkronisasi & Ketahanan (`BmkgSyncService`)
- **Retry & Timeout**: `Http::timeout(8)->retry(2, 300)` agar aman terhadap error 404/timeout sesaat saat server BMKG memperbarui file per menit.
- **Fallback Otomatis**: Jika fetch ke BMKG gagal, aplikasi tetap melayani data terakhir dari MySQL sambil menampilkan indikator *"Terakhir disinkronkan: X menit lalu"* dan mencatat kegagalan di `sync_logs`.
- **Smart Cache + On-Demand Sync**:
  - Cache TTL di MySQL (gempa/nowcast 5–15 menit; prakiraan cuaca `adm4` 1–3 jam).
  - Tombol **Sync Now** (per lokasi pantauan) & **Sync All BMKG** (khusus Admin).
  - Artisan Command: `php artisan siagatara:sync-bmkg` (siap dijalankan manual di terminal saat demo atau lewat cron job).

---

## 3. Skema Database MySQL (6 Tabel Inti + Sanctum)

> **Catatan Hosting Gratis**: Karena **Render Free Tier** memakai *ephemeral disk*, tabel `citizen_reports` sengaja dirancang **tanpa upload file foto fisik** agar data laporan tidak pernah rusak/hilang ketika container restart.

```mermaid
erDiagram
    users ||--o{ watched_locations : "memantau (maks 5)"
    users ||--o{ citizen_reports : "mengirim"
    users ||--o{ citizen_reports : "memverifikasi (admin)"
    earthquakes ||--o{ citizen_reports : "terkait (opsional)"
    weather_alerts ||--o{ citizen_reports : "terkait (opsional)"

    users {
        bigint id PK
        string name
        string email UK
        string password
        enum role "admin | user"
        timestamp created_at
    }

    earthquakes {
        bigint id PK
        string event_hash UK
        datetime occurred_at
        decimal magnitude
        integer depth_km
        decimal latitude
        decimal longitude
        string region
        string potential
        string felt_mmi
        enum source_type "auto | terkini | dirasakan"
        timestamp synced_at
    }

    weather_alerts {
        bigint id PK
        string alert_hash UK
        string title
        string province
        text description
        string source_url
        datetime published_at
        boolean is_active
        timestamp synced_at
    }

    watched_locations {
        bigint id PK
        bigint user_id FK
        string label
        string adm4_code
        string province
        string regency
        string district
        string village
        decimal latitude
        decimal longitude
        json weather_cache_json
        timestamp weather_synced_at
    }

    citizen_reports {
        bigint id PK
        bigint user_id FK
        bigint earthquake_id FK "nullable"
        bigint weather_alert_id FK "nullable"
        enum category "gempa | banjir | angin_kencang | hujan_ekstrem | longsor"
        enum severity "rendah | sedang | tinggi"
        string location_name
        decimal latitude
        decimal longitude
        text description
        enum status "pending | verified | rejected | resolved"
        bigint verified_by FK "nullable"
        text admin_note "nullable"
        timestamp verified_at "nullable"
    }

    sync_logs {
        bigint id PK
        enum source "bmkg_gempa | bmkg_nowcast | bmkg_cuaca"
        enum triggered_by "system | user | admin | artisan"
        enum status "success | failed"
        integer records_synced
        integer http_status "nullable"
        integer duration_ms
        text error_message "nullable"
        timestamp created_at
    }
```

---

## 4. Aturan Bisnis Non-CRUD & Hak Akses Multi-Role

### Dua Pilar Fitur Pemersatu
1. **Pilar 1 — Wilayah Pantauan Pribadi (*Watched Locations*)**:
   - Maksimal **5 lokasi pantauan** per akun User.
   - Menampilkan ringkasan **prakiraan cuaca 3 harian BMKG** (di-cache di kolom `weather_cache_json`).
   - **Deteksi Jarak Gempa Otomatis (Haversine)**: Menghitung jarak (km) antara koordinat lokasi pantauan dengan episenter gempa terbaru; menampilkan badge **"Dekat Episenter (< 150 km)"** apabila berada dalam radius 150 km.
   - **Pencocokan Nowcast Otomatis**: Menampilkan badge **"Waspada Cuaca"** apabila terdapat `weather_alerts` aktif yang `province` atau `description`-nya cocok dengan provinsi/kecamatan lokasi pantauan.
2. **Pilar 2 — Laporan Kondisi Lapangan Warga (*Citizen Hazard Reports*)**:
   - User mengisi kategori, tingkat keparahan, lokasi + koordinat (lewat **Pin Picker Leaflet**), deskripsi, serta tautan opsional ke data gempa/nowcast BMKG terkait.
   - **Workflow Moderasi Admin**: `pending` → `verified` / `rejected` → `resolved` disertai `admin_note`, `verified_by`, dan `verified_at`.
   - **Integritas & Anti-Spam**: User hanya boleh mengedit/menghapus laporannya selama status masih `pending` (terkunci setelah dimoderasi Admin), serta dibatasi **maksimal 5 laporan per jam per user** (Laravel Rate Limiter).

### Matrix Hak Akses
| Fitur / Modul | Publik (Guest) | User (Login) | Admin (Login) |
| :--- | :---: | :---: | :---: |
| Beranda, Peta Gempa, Nowcast, Cek Cuaca `adm4`, Feed Laporan `verified`, `/docs/api` | ✅ | ✅ | ✅ |
| Kelola Wilayah Pantauan Pribadi (maks 5 + Sync Now) | ❌ | ✅ | ✅ |
| Kirim / Edit / Hapus Laporan Warga Sendiri (saat `pending`) | ❌ | ✅ | ✅ |
| Manajemen Bearer Token Sanctum Pribadi | ❌ | ✅ | ✅ |
| Dashboard Analitik (4 KPI + 3 Chart.js) | ❌ | ❌ | ✅ |
| Moderasi Laporan Warga (`verify` / `reject` / `resolve`) | ❌ | ❌ | ✅ |
| Trigger **Sync All BMKG**, Audit `sync_logs`, Manajemen User/Role, Export CSV (opsional) | ❌ | ❌ | ✅ |

---

## 5. Kontrak Internal REST API (`/api/v1/...`)

Seluruh endpoint di bawah otomatis terdokumentasi secara interaktif di **`/docs/api`** menggunakan **`dedoc/scramble`** (Gate `viewApiDocs` dibuka untuk publik di environment production).

| Method | Endpoint | Auth | Deskripsi |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/login` | Publik | Login email & password → mengembalikan Bearer Token Sanctum |
| `POST` | `/api/v1/auth/logout` | Sanctum | Revoke token aktif saat ini |
| `GET` | `/api/v1/earthquakes` | Publik | Daftar arsip gempa (filter: `min_magnitude`, `source_type`, `search`, paginated) |
| `GET` | `/api/v1/earthquakes/{id}` | Publik | Detail 1 kejadian gempa + laporan warga terverifikasi terkait |
| `GET` | `/api/v1/weather-alerts` | Publik | Daftar peringatan dini cuaca / Nowcast (filter: `active_only`, `province`) |
| `GET` | `/api/v1/weather/{adm4}` | Publik | Prakiraan cuaca 3 harian BMKG dengan smart cache |
| `GET` | `/api/v1/regions/{level}` | Publik | Proxy `wilayah.id` (cache 24 jam) untuk dropdown bertingkat UI |
| `GET` | `/api/v1/reports` | Publik | Daftar laporan warga berstatus `verified` (untuk feed & layer peta) |
| `GET` | `/api/v1/stats/summary` | Publik | Ringkasan KPI & dataset statistik untuk Chart.js |
| `GET` | `/api/v1/watched-locations` | Sanctum | Daftar lokasi pantauan user + jarak gempa (km) & status Nowcast |
| `POST` | `/api/v1/watched-locations` | Sanctum | Tambah lokasi pantauan (validasi batas maks 5) |
| `DELETE` | `/api/v1/watched-locations/{id}` | Sanctum | Hapus lokasi pantauan milik user |
| `POST` | `/api/v1/reports` | Sanctum | Kirim laporan kondisi warga (rate-limit 5/jam) |
| `POST` | `/api/v1/admin/sync` | Sanctum (Admin) | Trigger sinkronisasi data BMKG & kembalikan ringkasan `sync_logs` |

---

## 6. Panduan Halaman & Komponen UI (Referensi untuk Mockup)

Bagian ini disusun khusus agar kamu mudah merancang **mockup tampilan `Siagatara`** sebelum masuk tahap implementasi kode:

### A. Halaman Publik (Navbar Utama + Footer Atribusi Resmi BMKG)
1. **Beranda Monitoring (`/`)**
   - **Alert Bar / Ticker Peringatan Dini Cuaca (Nowcast)** aktif teratas.
   - **Kartu Sorotan Gempa Terbaru (`autogempa`)**: Magnitudo besar (badge warna), wilayah, kedalaman, waktu WIB, potensi tsunami/MMI, indikator *"Terakhir disinkronkan: X menit lalu"*.
   - **Peta Interaktif Utama (Leaflet + OpenStreetMap)**:
     - Toggle Layer 1: **Episenter Gempa** (lingkaran hijau `< 4.5`, kuning `4.5–5.4`, merah `≥ 5.5` + popup detail).
     - Toggle Layer 2: **Laporan Warga Terverifikasi** (pin warna per kategori).
   - **Widget Cek Cuaca Cepat** (shortcut ke `/cuaca`) & **Preview 5 Laporan Warga Terverifikasi Terbaru**.
2. **Arsip & Pemantauan Gempa (`/gempa`)**
   - Filter bar (`min_magnitude`, `source_type`, pencarian wilayah) + tabel/kartu daftar gempa + modal/halaman detail beserta peta mini episenter dan laporan warga terkait.
3. **Prakiraan Cuaca 3 Harian (`/cuaca`)**
   - **10–15 tombol shortcut kelurahan/kota populer** (1-klik langsung tampil).
   - **Dropdown Bertingkat 4 Level** (Provinsi → Kab/Kota → Kecamatan → Kelurahan/Desa) via Alpine.js/Fetch.
   - **Kartu Cuaca Saat Ini & 3 Harian** (ikon SVG resmi BMKG, suhu °C, kelembapan %, kecepatan/arah angin) + **Grafik Garis Tren Suhu 3 Harian (Chart.js)** + tombol *"Simpan ke Wilayah Pantauan"* (jika sudah login).
4. **Peringatan Dini Cuaca / Nowcast (`/peringatan-dini`)**
   - Filter berdasarkan provinsi & status aktif + daftar kartu peringatan dini berisi judul, waktu terbit, daftar kecamatan terdampak, dan tautan sumber BMKG.
5. **Feed Laporan Warga (`/laporan`)**
   - Filter berdasarkan kategori & tingkat keparahan + daftar laporan berstatus `verified` + tombol CTA *"Kirim Laporan Kondisi"* (arahkan ke login jika belum masuk).
6. **Auth Pages (`/login`, `/register`)** — standar Breeze yang disesuaikan dengan tema visual `Siagatara`.

### B. Halaman User (Login)
7. **Wilayah Pantauan Pribadi (`/pantauan`)**
   - Counter kuota (`X / 5 Lokasi`), tombol **+ Tambah Wilayah Pantauan** (pakai dropdown bertingkat `adm4`).
   - Grid **maksimal 5 kartu lokasi**: nama label (*Rumah/Kampus*), kelurahan–provinsi, suhu & ikon cuaca BMKG terkini, **Badge "Waspada Cuaca"** (jika kena Nowcast), **Jarak ke Gempa Terbaru (km)** + **Badge "Dekat Episenter (< 150 km)"**, tombol **Sync Now** dan **Hapus**.
8. **Laporan Saya & Form Buat/Edit Laporan (`/laporan-saya`, `/laporan/buat`)**
   - Daftar laporan milik user beserta status (`pending` / `verified` / `rejected` / `resolved`) dan catatan Admin (`admin_note`). Tombol Edit/Hapus hanya aktif saat status `pending`.
   - Form Buat Laporan dengan **Peta Pin Picker Interaktif (Leaflet)** untuk memilih `latitude, longitude` hanya dengan klik peta + dropdown opsional tautan ke gempa/nowcast aktif.
9. **Manajemen API Token (`/profile/api-tokens`)**
   - Form buat Bearer Token Sanctum baru (input nama token), kotak copy-sekali token yang baru dibuat, daftar token aktif + tombol Revoke, serta tautan langsung ke `/docs/api`.

### C. Halaman Admin (Role `admin`)
10. **Dashboard Analitik Admin (`/admin/dashboard`)**
    - Header dengan tombol **Sync All BMKG** (tampilkan spinner & hasil sync) dan tombol opsional **Export CSV**.
    - **4 KPI Cards**: Total Gempa Terarsip, Nowcast Aktif Saat Ini, Laporan Warga (`Pending` / `Verified`), Tingkat Sukses Sync BMKG (%).
    - **3 Grafik Chart.js**:
      1. *Bar Chart*: Distribusi Gempa berdasarkan rentang Magnitudo (`<4.0`, `4.0–4.9`, `5.0–5.9`, `≥6.0`).
      2. *Doughnut Chart*: Sebaran Laporan Warga per Kategori & Status Verifikasi.
      3. *Line Chart*: Tren Aktivitas Gempa & Laporan Warga (7–14 hari terakhir).
11. **Moderasi Laporan Warga (`/admin/laporan`)**
    - Tab filter status (`pending`, `verified`, `rejected`, `resolved`), detail laporan + lokasi di peta mini, input `admin_note`, dan tombol aksi cepat **Verifikasi / Tolak / Tandai Selesai**.
12. **Audit Log Sinkronisasi (`/admin/sync-logs`)**
    - Tabel riwayat `sync_logs` (sumber BMKG, pemicu, status badge sukses/gagal, jumlah record, kode HTTP, durasi ms, pesan error).
13. **Manajemen Pengguna (`/admin/users`)**
    - Tabel user terdaftar + aksi ubah role (`user` ↔ `admin`).

---

## 7. Jadwal Eksekusi Ketat (3–5 Hari)

| Hari | Target Utama | Output Terverifikasi |
| :--- | :--- | :--- |
| **Hari 1** | Fondasi & Backend Sync | Install Laravel 12 + Breeze (Blade) + Sanctum + Scramble; 6 migrasi + seeder (Admin, User demo, shortcut lokasi); `BmkgSyncService` (Gempa JSON, Cuaca `adm4` JSON, Nowcast RSS XML) + proxy `wilayah.id` + Artisan command `siagatara:sync-bmkg`. |
| **Hari 2** | Portal Publik & Visualisasi | Implementasi UI sesuai mockup untuk Beranda + Peta Leaflet 2 layer, halaman `/gempa`, `/cuaca` (dropdown bertingkat + grafik suhu Chart.js), `/peringatan-dini`, dan `/laporan`. |
| **Hari 3** | Fitur Non-CRUD Multi-Role | Pilar 1 (`/pantauan` + Haversine + Nowcast match + Sync Now), Pilar 2 (`/laporan-saya` + Pin Picker Leaflet + Moderasi Admin + rate-limit), dan halaman Manajemen Token Sanctum. |
| **Hari 4** | REST API, Analitik & Deploy | Seluruh endpoint `/api/v1/...` + `/docs/api` (Scramble), Dashboard Analitik Admin (4 KPI + 3 Chart.js) + `sync_logs` + Manajemen User, Export CSV (opsional), lalu deploy ke **Render + TiDB Cloud Starter**. |
| **Hari 5** | Buffer, Testing & Demo Prep | Uji end-to-end live di URL production, verifikasi skenario fallback saat error API, poles responsivitas UI, dan siapkan skenario demo dosen. |

---

## 8. Checklist Deploy Production Gratis (Render + TiDB Cloud Starter)

- **Container & Build**: Siapkan `Dockerfile` (PHP 8.2 + ekstensi `pdo_mysql`, `xml`, `mbstring`, `curl`, Composer, dan Node untuk `npm run build` aset Vite Tailwind/Alpine) + entrypoint script menjalankan `php artisan migrate --force`, `config:cache`, `route:cache`, `view:cache`.
- **Database TiDB Cloud Starter**: Buat cluster gratis tanpa kartu kredit → ambil kredensial host/port (`4000`) + sertifikat CA TLS (`MYSQL_ATTR_SSL_CA` di `config/database.php` untuk koneksi terenkripsi).
- **HTTPS & Proxy Render**: Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<app>.onrender.com`, `SESSION_SECURE_COOKIE=true`, dan konfigurasi `trustProxies(at: '*')` di `bootstrap/app.php` agar URL pagination/Breeze/Scramble selalu `https://`.
- **Live `/docs/api` di Production**: Definisikan `Gate::define('viewApiDocs', fn (?User $user) => true);` di `AppServiceProvider` agar dokumentasi interaktif Scramble terbuka saat dinilai dosen.
- **Tips Saat Presentasi**: Buka URL Render 1 menit sebelum demo agar container bangun dari mode sleep (15 menit idle), atau jalankan 1x `Sync All BMKG` sesaat sebelum presentasi agar data gempa & nowcast segar.
