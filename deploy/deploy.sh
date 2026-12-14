#!/usr/bin/env bash
# Release a tagged version: backup first, build into a new release folder,
# switch the symlink, keep the previous five for rollback, and write a line
# in the deploy log. Run as the madarij user:  bash deploy.sh v1.0.0
set -euo pipefail

TAG="${1:?usage: deploy.sh <tag>}"
APP_DIR=/srv/madarij
REPO="$(sed -n 's/^DEPLOY_REPO=//p' "$APP_DIR/shared/.env")"
[ -n "$REPO" ] || { echo "DEPLOY_REPO is missing from $APP_DIR/shared/.env"; exit 1; }
RELEASE="$APP_DIR/releases/$(date -u +%Y%m%d%H%M%S)-$TAG"
LOG="$APP_DIR/logs/deploys.log"

# No deploy without a successful backup first (baseline rule 8).
if [ -L "$APP_DIR/current" ]; then
    bash "$APP_DIR/current/deploy/backup.sh"
fi

git clone --quiet --depth 1 --branch "$TAG" "$REPO" "$RELEASE"
cd "$RELEASE"
COMMIT="$(git rev-parse --short HEAD)"
rm -rf storage .git
ln -s "$APP_DIR/shared/storage" storage
ln -s "$APP_DIR/shared/.env" .env

composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
npm ci --no-audit --no-fund
npm run build
rm -rf node_modules

# A missing key is never replaced silently: a new one would make the
# encrypted national IDs and mobiles unreadable. First deploy only, on purpose:
#   MADARIJ_FIRST_DEPLOY=1 bash deploy.sh v1.0.0
if ! grep -q '^APP_KEY=base64:' .env; then
    if [ "${MADARIJ_FIRST_DEPLOY:-0}" = "1" ]; then
        php artisan key:generate --force
    else
        echo "APP_KEY is missing from the environment file. Restore the original key; stopping."
        exit 1
    fi
fi
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

PREVIOUS="$(readlink -f "$APP_DIR/current" || true)"
ln -sfn "$RELEASE" "$APP_DIR/current.new" && mv -T "$APP_DIR/current.new" "$APP_DIR/current"
sudo systemctl reload php8.5-fpm
sudo systemctl restart madarij-queue

# Logged as soon as the release is live, so rollback.sh knows the previous one
# even if the checks below fail.
echo "$(date -u +%FT%TZ) deploy $TAG $COMMIT previous=$(basename "${PREVIOUS:-none}")" >> "$LOG"

bash "$APP_DIR/current/deploy/check.sh" || { echo "$(date -u +%FT%TZ) check-failed $TAG; run deploy/rollback.sh" >> "$LOG"; exit 1; }
echo "$(date -u +%FT%TZ) check-ok $TAG" >> "$LOG"
ls -1dt "$APP_DIR"/releases/* | tail -n +6 | xargs -r rm -rf
echo "Deployed $TAG ($COMMIT)."
