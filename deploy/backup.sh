#!/usr/bin/env bash
# Nightly and pre-deploy backup: database dump and private uploads, kept 14
# days on the server. Copying them off the server is set up with the host.
set -euo pipefail
APP_DIR=/srv/madarij
STAMP="$(date -u +%Y%m%d%H%M%S)"
DEST="$APP_DIR/backups/$STAMP"
umask 077
mkdir -p "$DEST"
set -a; . "$APP_DIR/shared/.env"; set +a
PGPASSWORD="$DB_PASSWORD" pg_dump -h 127.0.0.1 -U "$DB_USERNAME" -Fc "$DB_DATABASE" > "$DEST/db.dump"
tar -C "$APP_DIR/shared/storage/app" -czf "$DEST/private.tar.gz" private
pg_restore --list "$DEST/db.dump" > /dev/null
find "$APP_DIR/backups" -mindepth 1 -maxdepth 1 -type d -mtime +14 -exec rm -rf {} +
echo "$(date -u +%FT%TZ) backup $STAMP ok"
