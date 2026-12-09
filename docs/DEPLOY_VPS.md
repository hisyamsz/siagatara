# Panduan Deployment VPS (Docker Compose + Host Reverse Proxy)

Panduan ini menjelaskan cara men-deploy **Siagatara** ke VPS Linux mandiri (1–2 GB RAM, 20 GB SSD) menggunakan Docker Compose (`app`, `db`, `scheduler`) di balik Nginx reverse proxy pada host dengan HTTPS Certbot.

---

## 1. Spesifikasi VPS yang Direkomendasikan

- **Minimum**: 1 vCPU, 1 GB RAM, 20 GB SSD (wajib membuat **2 GB swap** sebelum build).
- **Nyaman**: 1–2 vCPU, 2 GB RAM, 20–40 GB SSD.
- **Lokasi**: Jakarta (ID) atau Singapura (SG) untuk latensi rendah ke API BMKG dan pengguna Indonesia.
- **OS**: Ubuntu 22.04 LTS atau Ubuntu 24.04 LTS / Debian 12.

---

## 2. Persiapan Awal Server (Docker, Swap & Nginx)

Masuk ke VPS via SSH sebagai user dengan akses `sudo`.

### 2.1 Buat Swap File 2 GB (Wajib untuk VPS 1 GB RAM)

Proses `npm run build` dan `composer install` di dalam multi-stage Docker build membutuhkan lonjakan memori sementara. Tambahkan 2 GB swap agar tidak terkena *Out-Of-Memory (OOM)*:

```bash
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
free -h
```

### 2.2 Install Docker Engine & Compose Plugin

```bash
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker "$USER"
newgrp docker
docker --version
docker compose version
```

### 2.3 Install Nginx & Certbot di Host

```bash
sudo apt-get update
sudo apt-get install -y nginx certbot python3-certbot-nginx
```

---

## 3. Clone Repository & Konfigurasi `.env`

```bash
sudo mkdir -p /opt/siagatara
sudo chown "$USER":"$USER" /opt/siagatara
git clone <URL_REPO_ANDA> /opt/siagatara
cd /opt/siagatara
cp .env.docker.example .env
```

### 3.1 Generate `APP_KEY` & Isi Secret Produksi

Buat `APP_KEY` acak berformat base64 (tanpa perlu PHP terpasang di host):

```bash
echo "base64:$(openssl rand -base64 32)"
```

Edit `.env` (`nano .env`) dan pastikan seluruh nilai berikut terisi benar:

| Variabel | Nilai Wajib / Contoh | Keterangan |
| :--- | :--- | :--- |
| `APP_ENV` | `production` | Mode produksi Laravel |
| `APP_DEBUG` | `false` | Matikan stack trace publik |
| `APP_KEY` | `base64:...` | Hasil `openssl rand -base64 32` |
| `APP_URL` | `https://siagatara.domainanda.com` | Wajib diawali `https://` agar redirect, aset Vite, dan `/docs/api.json` memakai HTTPS |
| `SESSION_SECURE_COOKIE` | `true` | Cookie sesi hanya lewat HTTPS (`false` jika akses sementara lewat HTTP IP:port) |
| `APP_BIND_IP` | `0.0.0.0` atau `127.0.0.1` | Gunakan `0.0.0.0` untuk akses langsung IP:port, atau `127.0.0.1` jika berada di balik reverse proxy Nginx host |
| `APP_PORT` | `8080` | Port aplikasi pada host VPS |
| `DB_PASSWORD` | Password kuat acak | Password user MariaDB internal |
| `DB_ROOT_PASSWORD` | Password kuat acak berbeda | Password root MariaDB internal |
| `SEED_ADMIN_EMAIL` | `admin@domainanda.com` | Akun admin awal (`ProductionSeeder`) |
| `SEED_ADMIN_PASSWORD` | Password kuat admin | Dibuat sekali saat user belum ada |

> **Opsional (Migrasi ke TiDB Cloud Starter):** Kontainer produksi sudah membundel `/etc/ssl/certs/ca-certificates.crt` dan mendukung `MYSQL_ATTR_SSL_CA`. Anda cukup mengganti `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` serta menghapus komentar `# MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt` di `.env` tanpa rebuild image.

> **Keamanan Kredensial Admin:** Setelah deployment pertama berhasil dan akun admin sudah terbuat, Anda boleh mengosongkan `SEED_ADMIN_PASSWORD` di `.env`. `ProductionSeeder` bersifat idempoten (`firstOrCreate` berdasarkan email) dan tidak pernah menimpa password maupun role akun yang sudah ada.

---

## 4. Deploy Pertama & Update Rutin

Jalankan build dan nyalakan seluruh stack (`db`, `app`, `scheduler`):

```bash
cd /opt/siagatara
docker compose up -d --build
```

Pantau status kontainer dan log startup:

```bash
docker compose ps
docker compose logs -f app
```

Saat boot pertama dalam mode `web`, entrypoint otomatis:
1. Memastikan direktori `storage/` dan `bootstrap/cache/` dapat ditulis.
2. Menunggu `db` siap menerima koneksi.
3. Menjalankan `php artisan migrate --force`.
4. Menjalankan `ProductionSeeder` (mengisi 19 **Popular Locations** + 1 akun admin tanpa data demo).
5. Menghangatkan `config:cache`, `route:cache`, `view:cache`, dan `scramble:cache`.
6. Memicu 1x `siagatara:sync-bmkg` di background (non-blocking) apabila tabel `earthquakes` masih kosong.

Untuk **update versi berikutnya**:

```bash
cd /opt/siagatara
git pull origin main
docker compose up -d --build
```

---

## 5. Konfigurasi Host Nginx Reverse Proxy & Certbot HTTPS

Salin template virtual host dan sesuaikan `server_name`:

```bash
sudo cp /opt/siagatara/deploy/nginx/siagatara.conf.example /etc/nginx/sites-available/siagatara.conf
sudo nano /etc/nginx/sites-available/siagatara.conf
sudo ln -sf /etc/nginx/sites-available/siagatara.conf /etc/nginx/sites-enabled/siagatara.conf
sudo nginx -t
sudo systemctl reload nginx
```

Terbitkan sertifikat TLS Let's Encrypt menggunakan Certbot:

```bash
sudo certbot --nginx -d siagatara.domainanda.com
```

---

## 6. Backup Otomatis & Restore Database

### 6.1 Backup Manual & Cron Harian

Skrip `deploy/scripts/backup-db.sh` membuat arsip terkompresi `.sql.gz` di `/opt/siagatara/backups/` dan menghapus backup yang lebih tua dari 14 hari:

```bash
cd /opt/siagatara
./deploy/scripts/backup-db.sh
```

Jadwalkan backup otomatis setiap pukul `02:30` WIB via `crontab -e`:

```cron
30 2 * * * cd /opt/siagatara && ./deploy/scripts/backup-db.sh >> /var/log/siagatara-backup.log 2>&1
```

### 6.2 Restore Database dari Arsip `.sql.gz`

```bash
cd /opt/siagatara
source .env
gunzip -c backups/siagatara-YYYYMMDD-HHMMSS.sql.gz | \
  docker compose exec -T db mariadb -u root -p"$DB_ROOT_PASSWORD" "$DB_DATABASE"
```

---

## 7. Checklist Verifikasi Pasca-Deploy

1. **Kesehatan kontainer**: `docker compose ps` menunjukkan `db` (`healthy`), `app` (`healthy`), dan `scheduler` (`running`).
2. **Endpoint `/up`**: `curl -fsS https://siagatara.domainanda.com/up` mengembalikan HTTP `200`.
3. **Portal publik & 19 Popular Locations**: buka `/`, `/gempa`, `/cuaca` (19 tombol lokasi populer tampil), `/peringatan-dini`, dan `/laporan`.
4. **Kepatuhan BMKG**: footer atribusi resmi `BMKG` dan `wilayah.id` tampil di seluruh halaman; tidak ada request ke `.mmi.jpg`.
5. **Dokumentasi API**: `/docs/api` dan `/docs/api.json` dapat diakses tamu tanpa login, menampilkan atribusi BMKG dan 14 endpoint `/api/v1` dengan server URL `https://`.
6. **Login Admin & Kebersihan Data**: login di `/login` menggunakan `SEED_ADMIN_EMAIL`/`SEED_ADMIN_PASSWORD` menuju `/admin/dashboard`, dan pastikan akun demo `warga@siagatara.id` maupun laporan demo tidak ada.
7. **Sync BMKG & Scheduler**: cek `/admin/sync-logs` atau `docker compose logs scheduler` untuk memastikan `php artisan schedule:work` berjalan setiap 10 menit tanpa error.
