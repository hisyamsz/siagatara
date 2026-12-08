# VPS Docker Compose Deployment Behind Host Reverse Proxy

Status: accepted

Siagatara requires reliable 24/7 execution of Laravel's Console Scheduler (`siagatara:sync-bmkg` every 10 minutes) so the **Earthquake** archive grows beyond BMKG's rolling 15-event feeds, alongside low-latency access for Indonesian users and persistent database storage.

We deploy Siagatara via Docker Compose (`app`, `db`, and `scheduler` services) on a self-managed 1–2 GB RAM VPS running behind a host-level Nginx (or Apache) reverse proxy, while keeping `MYSQL_ATTR_SSL_CA` in `config/database.php` and bundling `/etc/ssl/certs/ca-certificates.crt` inside the container image so migrating to an external TLS database such as TiDB Cloud Starter remains a zero-code-change `.env` swap.

## Considered Options

- **Render Free Tier Docker Web Service + TiDB Cloud Starter**: Rejected as the primary production target because Render Free Tier sleeps after 15 minutes of inactivity, lacks SSH access for ad-hoc maintenance, and has no built-in 24/7 cron/scheduler without an external pinger or paid worker tier.
- **Bare-metal XAMPP/PHP-FPM + Systemd directly on VPS**: Rejected because host PHP/Node/extension upgrades can conflict with other applications on the same VPS, whereas multi-stage Docker Compose isolates Siagatara's PHP 8.2, Nginx, MariaDB 11.4, and scheduler runtime cleanly.
- **Host port 80/443 published directly by Docker**: Rejected because publishing `0.0.0.0:80/443` from a container prevents sharing the VPS across multiple domains/applications. Binding `app` strictly to `127.0.0.1:${APP_PORT:-8080}:8080` lets host Nginx manage TLS certificates via Certbot and route multiple virtual hosts safely.
