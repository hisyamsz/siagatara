#!/usr/bin/env sh
set -eu

cd /var/www/html

ensure_writable_dirs() {
    mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache

    chown -R www-data:www-data storage bootstrap/cache
    chmod -R ug+rwX storage bootstrap/cache
}

require_app_key() {
    if [ "${APP_ENV:-production}" = "production" ] && [ -z "${APP_KEY:-}" ]; then
        echo "[siagatara] ERROR: APP_KEY is required when APP_ENV=production." >&2
        exit 1
    fi
}

db_query() {
    php -r '
        $sql = $argv[1] ?? "";
        $host = getenv("DB_HOST") ?: "db";
        $port = getenv("DB_PORT") ?: "3306";
        $db = getenv("DB_DATABASE") ?: "siagatara";
        $user = getenv("DB_USERNAME") ?: "root";
        $pass = getenv("DB_PASSWORD") ?: "";
        $ca = getenv("MYSQL_ATTR_SSL_CA");
        $options = [PDO::ATTR_TIMEOUT => 3];
        if ($ca && defined("PDO::MYSQL_ATTR_SSL_CA")) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        }
        try {
            $pdo = new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, $options);
            if ($sql === "") {
                exit(0);
            }
            $stmt = $pdo->query($sql);
            if ($stmt === false) {
                exit(1);
            }
            $val = $stmt->fetchColumn();
            if ($val !== false) {
                echo $val;
            }
            exit(0);
        } catch (Throwable $e) {
            exit(1);
        }
    ' "$1"
}

wait_until() {
    label="$1"
    sql="$2"
    max_attempts="${DB_WAIT_ATTEMPTS:-30}"
    attempt=1

    while [ "$attempt" -le "$max_attempts" ]; do
        if db_query "$sql" >/dev/null; then
            return 0
        fi

        echo "[siagatara] Waiting for ${label} (${attempt}/${max_attempts})..." >&2
        attempt=$((attempt + 1))
        sleep 2
    done

    echo "[siagatara] ERROR: Timed out waiting for ${label}." >&2
    exit 1
}

earthquakes_table_empty() {
    count="$(db_query 'SELECT COUNT(*) FROM earthquakes')"
    [ "${count:-1}" = "0" ]
}

mode="${1:-web}"

case "$mode" in
    web)
        ensure_writable_dirs
        require_app_key
        wait_until "database" ""

        echo "[siagatara] Running migrations..." >&2
        php artisan migrate --force

        echo "[siagatara] Running ProductionSeeder..." >&2
        php artisan db:seed --class="Database\\Seeders\\ProductionSeeder" --force

        echo "[siagatara] Refreshing framework and OpenAPI caches..." >&2
        php artisan optimize:clear
        php artisan config:cache
        php artisan route:cache
        php artisan view:cache
        php artisan scramble:cache

        if earthquakes_table_empty; then
            echo "[siagatara] Earthquakes table empty; triggering initial background BMKG sync..." >&2
            (php artisan siagatara:sync-bmkg || true) >/proc/1/fd/1 2>/proc/1/fd/2 &
        fi

        exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
        ;;
    scheduler)
        ensure_writable_dirs
        require_app_key
        wait_until "database migrations" "SELECT 1 FROM earthquakes LIMIT 1"

        echo "[siagatara] Warming config cache for scheduler..." >&2
        php artisan config:clear
        php artisan config:cache

        exec php artisan schedule:work
        ;;
    *)
        exec "$@"
        ;;
esac
