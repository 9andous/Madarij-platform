#!/usr/bin/env bash
# One-time hardening and setup of a fresh Ubuntu 24.04 server for Madarij.
# Reviewed in the repository before it runs (security baseline 2.5). Run as
# root once, after the SSH key login works:  bash provision.sh madarij-research.com
set -euo pipefail

DOMAIN="${1:?usage: provision.sh <domain>}"
APP_USER=madarij
APP_DIR=/srv/madarij

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get -y upgrade
apt-get install -y ca-certificates curl gnupg unzip git ufw fail2ban unattended-upgrades \
    nginx certbot python3-certbot-nginx lynis software-properties-common qpdf

# Security updates install themselves.
dpkg-reconfigure -f noninteractive unattended-upgrades

# SSH: key only, no root password login. A drop-in that sorts first wins over
# cloud images' 50-cloud-init.conf; the config is tested before reloading.
cat > /etc/ssh/sshd_config.d/00-madarij.conf <<'SSHD'
PasswordAuthentication no
KbdInteractiveAuthentication no
PermitRootLogin prohibit-password
SSHD
sshd -t
systemctl reload ssh
sshd -T | grep -Ei '^(passwordauthentication|kbdinteractiveauthentication|permitrootlogin) '

# Firewall: SSH and web only.
ufw default deny incoming
ufw default allow outgoing
ufw allow OpenSSH
ufw allow 'Nginx Full'
ufw --force enable
systemctl enable --now fail2ban

# PHP 8.5 (Ondřej Surý's PPA, the usual source for current PHP on Ubuntu).
add-apt-repository -y ppa:ondrej/php
# PostgreSQL 18 (the PostgreSQL project's own repository).
install -d /usr/share/postgresql-common/pgdg
curl -fsSL https://www.postgresql.org/media/keys/ACCC4CF8.asc -o /usr/share/postgresql-common/pgdg/apt.postgresql.org.asc
echo "deb [signed-by=/usr/share/postgresql-common/pgdg/apt.postgresql.org.asc] https://apt.postgresql.org/pub/repos/apt $(. /etc/os-release; echo "$VERSION_CODENAME")-pgdg main" > /etc/apt/sources.list.d/pgdg.list
# Node 26 for building the front-end assets (NodeSource's signed repository).
curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key -o /usr/share/keyrings/nodesource.asc
echo "deb [signed-by=/usr/share/keyrings/nodesource.asc] https://deb.nodesource.com/node_26.x nodistro main" > /etc/apt/sources.list.d/nodesource.list
apt-get update
apt-get install -y php8.5-fpm php8.5-cli php8.5-pgsql php8.5-mbstring php8.5-xml php8.5-curl php8.5-zip php8.5-intl php8.5-bcmath \
    postgresql-18 nodejs
# Composer installer, checked against its published SHA-384 before it runs.
curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
ACTUAL="$(sha384sum /tmp/composer-setup.php | cut -d' ' -f1)"
[ "$EXPECTED" = "$ACTUAL" ] || { echo "Composer installer checksum mismatch"; rm /tmp/composer-setup.php; exit 1; }
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm /tmp/composer-setup.php

# Application user and folders: releases, shared storage, env file 600.
id "$APP_USER" >/dev/null 2>&1 || adduser --system --group --home "$APP_DIR" --shell /bin/bash "$APP_USER"
# Ubuntu 24.04 creates the home folder 750; nginx must pass through it to reach public/.
chmod 711 "$APP_DIR"
install -d -o "$APP_USER" -g "$APP_USER" "$APP_DIR"/{releases,shared,shared/storage,backups,logs}
install -d -o "$APP_USER" -g "$APP_USER" "$APP_DIR"/shared/storage/{app/private,framework/cache,framework/sessions,framework/views,logs}
touch "$APP_DIR/shared/.env" && chown "$APP_USER:$APP_USER" "$APP_DIR/shared/.env" && chmod 600 "$APP_DIR/shared/.env"

# Database and its least-privilege user; the password goes only into .env.
DB_PASS="$(openssl rand -base64 30 | tr -d '/+=' | cut -c1-32)"
sudo -u postgres psql -v ON_ERROR_STOP=1 <<SQL
CREATE ROLE madarij LOGIN PASSWORD '${DB_PASS}';
CREATE DATABASE madarij OWNER madarij;
SQL
cat > "$APP_DIR/shared/.env" <<ENV
APP_NAME=مدارج
APP_ENV=production
APP_DEBUG=false
APP_URL=https://${DOMAIN}
APP_KEY=
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=madarij
DB_USERNAME=madarij
DB_PASSWORD=${DB_PASS}
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=daily
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_FROM_ADDRESS=no-reply@${DOMAIN}
MAIL_FROM_NAME=مدارج
MAIL_USERNAME=
MAIL_PASSWORD=
ENV
unset DB_PASS

# PHP-FPM pool, Nginx site, queue worker and scheduler.
install -m 644 "$(dirname "$0")/nginx.conf" /etc/nginx/sites-available/madarij
sed -i "s/__DOMAIN__/${DOMAIN}/g" /etc/nginx/sites-available/madarij
ln -sf /etc/nginx/sites-available/madarij /etc/nginx/sites-enabled/madarij
rm -f /etc/nginx/sites-enabled/default
sed -i 's/^user = .*/user = madarij/; s/^group = .*/group = madarij/' /etc/php/8.5/fpm/pool.d/www.conf
install -m 644 "$(dirname "$0")/madarij-queue.service" /etc/systemd/system/madarij-queue.service
echo "* * * * * madarij cd $APP_DIR/current && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/madarij
echo "30 2 * * * madarij bash $APP_DIR/current/deploy/backup.sh >> $APP_DIR/logs/backup.log 2>&1" >> /etc/cron.d/madarij
# The app user may reload PHP and restart its worker, nothing else.
cat > /etc/sudoers.d/madarij <<'SUDO'
madarij ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.5-fpm, /usr/bin/systemctl restart madarij-queue
SUDO
chmod 440 /etc/sudoers.d/madarij
visudo -cf /etc/sudoers.d/madarij
systemctl daemon-reload
systemctl enable php8.5-fpm madarij-queue
nginx -t && systemctl reload nginx

echo "Provisioned. Next: certbot --nginx -d ${DOMAIN}, mail keys in .env, then deploy.sh."
