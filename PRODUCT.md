# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Laravel 12, PHP 8.2, MySQL (local XAMPP; TiDB Cloud Starter in production), Laravel Breeze (Blade), Tailwind CSS, Alpine.js, Fetch API, Laravel Sanctum, `dedoc/scramble` (`/docs/api`), Leaflet.js + OpenStreetMap, Chart.js. Deployed on Render Free Docker Web Service at Rp 0.

## Users

- **Warga Indonesia (Publik / Guest — prioritas mobile-first):** Warga di ponsel saat gempa terasa atau hujan ekstrem datang, membutuhkan cek cepat episenter gempa terbaru, peringatan dini cuaca (nowcast) tingkat kecamatan, prakiraan cuaca 3 harian per kelurahan/desa (`adm4`), dan laporan kondisi lapangan warga yang sudah terverifikasi.
- **Pengguna Terdaftar (`role = user`):** Warga yang memantau hingga 5 lokasi penting (mis. Rumah, Kampus, Kantor) dengan deteksi otomatis jarak episenter (< 150 km) dan kecocokan peringatan dini cuaca, mengirim laporan kondisi berbasis pin peta, serta mengelola token Bearer Sanctum pribadi.
- **Admin / Moderator (`role = admin`):** Pengelola portal yang memantau KPI dan analitik kebencanaan di desktop, memoderasi laporan warga (`pending` -> `verified`/`rejected`/`resolved`), menjalankan sinkronisasi manual `"Sync All BMKG"`, memeriksa `sync_logs`, dan mengatur peran pengguna.

## Product Purpose

Menyatukan tiga layanan data terbuka resmi BMKG (gempa bumi, prakiraan cuaca 3 harian level desa/kelurahan `adm4`, dan peringatan dini cuaca/nowcast level kecamatan) bersama laporan kondisi lapangan warga yang terverifikasi dalam satu portal berbahasa Indonesia, lengkap dengan pantauan lokasi pribadi dan REST API internal (`/api/v1`) terdokumentasi di `/docs/api`.

## Positioning

Satu-satunya portal kebencanaan & cuaca berbasis data resmi BMKG yang menggabungkan pantauan lokasi pribadi berkode `adm4` (dengan perhitungan jarak Haversine < 150 km terhadap episenter gempa dan pencocokan nowcast otomatis) bersama laporan kondisi warga terverifikasi dalam satu peta dua lapis, tetap dapat diakses dari cache MySQL saat hulu BMKG lambat atau gagal, serta berperan sekaligus sebagai API Consumer dan API Provider (`/api/v1` + `/docs/api`).

## Operating Context

- **Skenario utama (mobile-first):** Warga membuka portal di HP dalam kondisi mendesak (gempa baru terjadi atau hujan lebat/angin kencang), kadang di luar ruangan atau di bawah pencahayaan tidak ideal dengan koneksi seluler terbatas; mereka butuh hierarki informasi yang langsung terbaca dalam hitungan detik tanpa navigasi berbelit.
- **Skenario sekunder (desktop):** Pemantauan harian di laptop, pengelolaan wilayah pantauan, eksplorasi API `/docs/api`, moderasi laporan oleh admin, dan demonstrasi mata kuliah Pemrograman Web 2.
- **Keterandalan data:** Data BMKG disinkronkan dengan timeout ketat dan fallback otomatis ke cache MySQL, selalu menampilkan indikator kesegaran data (`"Terakhir disinkronkan: X menit lalu"`).

## Capabilities and Constraints

- **Bahasa antarmuka:** 100% Bahasa Indonesia untuk seluruh label, navigasi, badge status, filter, pesan validasi, dan footer.
- **Atribusi wajib BMKG:** Setiap halaman web (footer) dan deskripsi `/docs/api` wajib mencantumkan BMKG (Badan Meteorologi, Klimatologi, dan Geofisika) sebagai sumber data resmi.
- **Tanpa upload foto fisik:** Laporan warga hanya menyimpan kategori, tingkat keparahan, lokasi, koordinat Pin Picker Leaflet, deskripsi teks, dan tautan opsional ke gempa/peringatan dini terkait (karena disk Render Free bersifat ephemeral).
- **Tanpa hotlink `.mmi.jpg` BMKG:** Visualisasi episenter menggunakan peta interaktif Leaflet.js + OpenStreetMap (bukan gambar shakemap BMKG yang mengembalikan HTTP 403).
- **Aturan bisnis inti:** Maksimal 5 lokasi pantauan per akun (`"X / 5 Lokasi"`), badge `"Dekat Episenter (< 150 km)"` via Haversine, badge `"Waspada Cuaca"` via pencocokan nowcast, edit/hapus laporan hanya saat status `pending`, rate limit 5 laporan/jam/user, dan 14 endpoint REST API `/api/v1`.
- **Cakupan deliverable FigCraft awal:** Design System & Komponen + 6 layar utama lintas 3 role (`/`, `/cuaca`, `/pantauan`, `/laporan/buat`, `/admin/dashboard`, `/admin/laporan`) + 2 tampilan mobile prioritas.

## Brand Commitments

- **Nama produk:** Siagatara (gabungan "Siaga" + "tara" dari Nusantara).
- **Atribusi resmi:** Mencantumkan "BMKG (Badan Meteorologi, Klimatologi, dan Geofisika)" secara konsisten dan jelas sebagai sumber data.

## Evidence on Hand

- Dokumen spesifikasi lengkap tersedia di `PRD.md` dan `BLUEPRINT.md` di direktori proyek.
- Seluruh 3 sumber data BMKG dan `wilayah.id` telah diverifikasi aktif (HTTP 200).
- Data contoh pada mockup UI (kejadian gempa, prakiraan cuaca `adm4`, peringatan dini kecamatan, dan laporan warga) bersifat ilustratif berbasis format nyata BMKG Indonesia dan tidak boleh mengklaim angka operasional produksi yang tidak ada.

## Product Principles

1. **Kejelasan dalam situasi genting:** Status bahaya, magnitudo, lokasi, waktu WIB, dan kesegaran sinkronisasi harus terbaca seketika pada layar ponsel maupun desktop.
2. **Pemisahan jelas antara data resmi BMKG dan laporan warga:** Sumber resmi BMKG dan laporan lapangan warga terverifikasi selalu dibedakan secara visual agar kepercayaan publik terjaga.
3. **Keterandalan yang jujur:** Jika data berasal dari cache atau sinkronisasi terakhir gagal, status kesegaran dan catatan error ditampilkan transparan.
4. **Ringkas di layar kecil, padat dan terstruktur di desktop:** Pengalaman mobile fokus pada cek cepat dan aksi inti; layar desktop memberi ruang peta, tabel, dan analitik admin yang efisien.
5. **Satu bahasa komponen lintas 3 peran:** Pengunjung publik, warga login, dan admin berbagi sistem visual, badge status, dan kontrol yang konsisten.

## Accessibility & Inclusion

- Kontras tinggi untuk keterbacaan di luar ruangan/pencahayaan layar ponsel saat kondisi darurat.
- Kode warna bahaya (magnitudo gempa, keparahan laporan, status moderasi) selalu didampingi label teks/ikon yang eksplisit, tidak bergantung pada warna semata.
- Target sentuh yang nyaman untuk penggunaan satu tangan pada perangkat mobile.
