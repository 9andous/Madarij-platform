#!/usr/bin/env bash
# Point current back at the previous release. Database migrations are not
# reversed; a release whose migration must be undone needs its own plan.
set -euo pipefail
APP_DIR=/srv/madarij
CURRENT="$(readlink -f "$APP_DIR/current")"
# The release that was live before the last successful deploy, from the log,
# so a release that failed before going live is never picked.
PREVIOUS_NAME="$(grep ' deploy ' "$APP_DIR/logs/deploys.log" | tail -n 1 | sed -n 's/.* previous=\([^ ]*\).*/\1/p')"
PREVIOUS="$APP_DIR/releases/$PREVIOUS_NAME"
[ -n "$PREVIOUS_NAME" ] && [ -d "$PREVIOUS" ] && [ "$PREVIOUS" != "$CURRENT" ] || { echo "No previous release recorded."; exit 1; }
ln -sfn "$PREVIOUS" "$APP_DIR/current.new" && mv -T "$APP_DIR/current.new" "$APP_DIR/current"
sudo systemctl reload php8.5-fpm
sudo systemctl restart madarij-queue
echo "$(date -u +%FT%TZ) rollback to $(basename "$PREVIOUS") from $(basename "$CURRENT")" >> "$APP_DIR/logs/deploys.log"
echo "Rolled back to $(basename "$PREVIOUS")."
