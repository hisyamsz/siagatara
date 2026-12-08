#!/usr/bin/env bash
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT_ROOT="$(cd "${SCRIPT_DIR}/../.." && pwd)"
ENV_FILE="${ENV_FILE:-${PROJECT_ROOT}/.env}"
BACKUP_DIR="${BACKUP_DIR:-${PROJECT_ROOT}/backups}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
COMPOSE_FILE="${COMPOSE_FILE:-${PROJECT_ROOT}/docker-compose.yml}"

read_env_value() {
    local key="$1"
    local file="$2"
    local line=""

    [ -f "$file" ] || return 0
    line="$(grep -E "^${key}=" "$file" | tail -n1 || true)"
    [ -n "$line" ] || return 0

    local val="${line#*=}"
    val="${val%\"}"
    val="${val#\"}"
    val="${val%\'}"
    val="${val#\'}"
    printf '%s' "$val"
}

DB_DATABASE="${DB_DATABASE:-$(read_env_value DB_DATABASE "$ENV_FILE")}"
DB_USERNAME="${DB_USERNAME:-$(read_env_value DB_USERNAME "$ENV_FILE")}"
DB_PASSWORD="${DB_PASSWORD:-$(read_env_value DB_PASSWORD "$ENV_FILE")}"
DB_ROOT_PASSWORD="${DB_ROOT_PASSWORD:-$(read_env_value DB_ROOT_PASSWORD "$ENV_FILE")}"

DB_DATABASE="${DB_DATABASE:-siagatara}"
DB_USERNAME="${DB_USERNAME:-siagatara}"

DUMP_USER="${DB_USERNAME}"
DUMP_PASS="${DB_PASSWORD}"
if [ -n "$DB_ROOT_PASSWORD" ]; then
    DUMP_USER="root"
    DUMP_PASS="$DB_ROOT_PASSWORD"
fi

mkdir -p "$BACKUP_DIR"

TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
OUT_FILE="${BACKUP_DIR}/${DB_DATABASE}-${TIMESTAMP}.sql.gz"

echo "[backup] Dumping database '${DB_DATABASE}' to ${OUT_FILE}..."
docker compose -f "$COMPOSE_FILE" --env-file "$ENV_FILE" exec -T db \
    sh -c 'exec mariadb-dump --single-transaction --quick -u"$1" -p"$2" "$3"' \
    -- "$DUMP_USER" "$DUMP_PASS" "$DB_DATABASE" | gzip -9 > "$OUT_FILE"

if [ ! -s "$OUT_FILE" ]; then
    echo "[backup] ERROR: Backup file is empty: ${OUT_FILE}" >&2
    rm -f "$OUT_FILE"
    exit 1
fi

echo "[backup] Backup complete: $(du -h "$OUT_FILE" | cut -f1)"

if [ "$RETENTION_DAYS" -gt 0 ] 2>/dev/null; then
    find "$BACKUP_DIR" -type f -name "*.sql.gz" -mtime +"$RETENTION_DAYS" -delete
    echo "[backup] Pruned backups older than ${RETENTION_DAYS} days."
fi
