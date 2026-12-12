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
PGPASSWORD="$DB_PASSWORD" pg_dump -h 127.0.0.1 -U "$DB_USERNAME" -Fc "$DB_DATABASE" > "$DEST/db.dump"
tar -C "$APP_DIR/shared/storage/app" -czf "$DEST/private.tar.gz" private
pg_restore --list "$DEST/db.dump" > /dev/null
KEY="$APP_DIR/shared/backup-public.asc"
if [ -s "$KEY" ]; then
    for f in "$DEST/db.dump" "$DEST/private.tar.gz"; do
        gpg --batch --quiet --trust-model always --recipient-file "$KEY" --output "$f.gpg" --encrypt "$f"
        rm "$f"
    done
else
    # An unencrypted backup is still better than none.
    echo "WARNING: $KEY is missing; backup $STAMP is NOT encrypted. Do not copy it off the server." >&2
fi
find "$APP_DIR/backups" -mindepth 1 -maxdepth 1 -type d -mtime +14 -exec rm -rf {} +
echo "$(date -u +%FT%TZ) backup $STAMP ok"
