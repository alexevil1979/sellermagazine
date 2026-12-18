#!/usr/bin/env bash
set -euo pipefail

# Production Backup Script for Digital Goods Store (MySQL 8.0 + storage/app)
APP_DIR="${APP_DIR:-/var/www/vaultkey}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/vaultkey}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
TIMESTAMP="$(date -u +%Y%m%d_%H%M%S)"

if [[ -f "${APP_DIR}/.env" ]]; then
  set -a
  # shellcheck disable=SC1091
  source "${APP_DIR}/.env"
  set +a
fi

mkdir -p "${BACKUP_DIR}"
chmod 700 "${BACKUP_DIR}"

DB_FILE="${BACKUP_DIR}/db_${TIMESTAMP}.sql.gz"
FILES_FILE="${BACKUP_DIR}/storage_${TIMESTAMP}.tar.gz"

echo "[${TIMESTAMP}] Dumping MySQL database ${DB_DATABASE}..."
MYSQL_PWD="${DB_PASSWORD}" mysqldump \
  --host="${DB_HOST:-127.0.0.1}" \
  --port="${DB_PORT:-3306}" \
  --user="${DB_USERNAME}" \
  --no-tablespaces \
  --single-transaction \
  --routines \
  --triggers \
  --default-character-set=utf8mb4 \
  "${DB_DATABASE}" | gzip -9 > "${DB_FILE}"

echo "[${TIMESTAMP}] Archiving storage/app..."
tar -czf "${FILES_FILE}" -C "${APP_DIR}" storage/app

# Optional AES-256-CBC encryption if BACKUP_ENCRYPTION_KEY is provided
if [[ -n "${BACKUP_ENCRYPTION_KEY:-}" ]]; then
  openssl enc -aes-256-cbc -pbkdf2 -salt -in "${DB_FILE}" -out "${DB_FILE}.enc" -pass env:BACKUP_ENCRYPTION_KEY
  rm -f "${DB_FILE}"
  openssl enc -aes-256-cbc -pbkdf2 -salt -in "${FILES_FILE}" -out "${FILES_FILE}.enc" -pass env:BACKUP_ENCRYPTION_KEY
  rm -f "${FILES_FILE}"
fi

echo "[${TIMESTAMP}] Pruning backups older than ${RETENTION_DAYS} days..."
find "${BACKUP_DIR}" -type f -mtime +"${RETENTION_DAYS}" -delete

echo "[${TIMESTAMP}] Backup completed successfully."
