#!/usr/bin/env bash
# Nightly and pre-deploy backup: database dump and private uploads, kept 14
# days on the server. Copying them off the server is set up with the host.
# Encrypted to shared/backup-public.asc; its private key never touches this
# server (docs/deploy.md), so the host alone cannot open its own backups.
set -euo pipefail
APP_DIR=/srv/madarij
STAMP="$(date -u +%Y%m%d%H%M%S)"
DEST="$APP_DIR/backups/$STAMP"
umask 077
mkdir -p "$DEST"
set -a; . "$APP_DIR/shared/.env"; set +a
# One consistent snapshot without locking; no cluster GTIDs, so it restores anywhere.
MYSQL_PWD="$DB_PASSWORD" mysqldump -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" \
    --single-transaction --set-gtid-purged=OFF --no-tablespaces "$DB_DATABASE" | gzip > "$DEST/db.sql.gz"
tar -C "$APP_DIR/shared/storage/app" -czf "$DEST/private.tar.gz" private
zcat "$DEST/db.sql.gz" | tail -n 1 | grep -q '^-- Dump completed' || { echo "Database dump is incomplete"; exit 1; }
KEY="$APP_DIR/shared/backup-public.asc"
if [ -s "$KEY" ]; then
    for f in "$DEST/db.sql.gz" "$DEST/private.tar.gz"; do
        gpg --batch --quiet --trust-model always --recipient-file "$KEY" --output "$f.gpg" --encrypt "$f"
        rm "$f"
    done
else
    # An unencrypted backup is still better than none.
    echo "WARNING: $KEY is missing; backup $STAMP is NOT encrypted. Do not copy it off the server." >&2
fi
find "$APP_DIR/backups" -mindepth 1 -maxdepth 1 -type d -mtime +14 -exec rm -rf {} +
echo "$(date -u +%FT%TZ) backup $STAMP ok"
