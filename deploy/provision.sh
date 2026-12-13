#!/usr/bin/env bash
# One-time hardening and setup of a fresh Ubuntu 26.04 server for Madarij.
# Reviewed in the repository before it runs (security baseline 2.5). Run as
# root once, after the SSH key login works:  bash provision.sh <domain>
# The MySQL 8.4 InnoDB Cluster is separate; docs/deploy.md connects to it.
set -euo pipefail

DOMAIN="${1:?usage: provision.sh <domain>}"
APP_USER=madarij
APP_DIR=/srv/madarij

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get -y upgrade
apt-get install -y ca-certificates curl gnupg unzip git ufw fail2ban unattended-upgrades \
    apache2 certbot python3-certbot-apache lynis qpdf cron mysql-client mysql-router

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
ufw allow 'Apache Full'
ufw --force enable
systemctl enable --now fail2ban

# PHP 8.5 from Ondřej Surý's own repository (his PPA has no packages for 26.04).
curl -fsSL https://packages.sury.org/debsuryorg-archive-keyring.deb -o /tmp/sury-keyring.deb
dpkg -i /tmp/sury-keyring.deb
rm /tmp/sury-keyring.deb
echo "deb [signed-by=/usr/share/keyrings/debsuryorg-archive-keyring.gpg] https://packages.sury.org/php/ $(. /etc/os-release; echo "$VERSION_CODENAME") main" > /etc/apt/sources.list.d/php.list
# Node 22 for building the front-end assets (NodeSource's signed repository).
curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key -o /usr/share/keyrings/nodesource.asc
echo "deb [signed-by=/usr/share/keyrings/nodesource.asc] https://deb.nodesource.com/node_22.x nodistro main" > /etc/apt/sources.list.d/nodesource.list
apt-get update
apt-get install -y php8.5-fpm php8.5-cli php8.5-mysql php8.5-mbstring php8.5-xml php8.5-curl php8.5-zip php8.5-intl php8.5-bcmath \
    nodejs
# Composer installer, checked against its published SHA-384 before it runs.
curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
EXPECTED="$(curl -fsSL https://composer.github.io/installer.sig)"
ACTUAL="$(sha384sum /tmp/composer-setup.php | cut -d' ' -f1)"
[ "$EXPECTED" = "$ACTUAL" ] || { echo "Composer installer checksum mismatch"; rm /tmp/composer-setup.php; exit 1; }
php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer
rm /tmp/composer-setup.php

# Application user and folders: releases, shared storage, env file 600.
id "$APP_USER" >/dev/null 2>&1 || adduser --system --group --home "$APP_DIR" --shell /bin/bash "$APP_USER"
# Ubuntu creates the home folder 750; Apache must pass through it to reach public/.
chmod 711 "$APP_DIR"
install -d -o "$APP_USER" -g "$APP_USER" "$APP_DIR"/{releases,shared,shared/storage,backups,logs}
install -d -o "$APP_USER" -g "$APP_USER" "$APP_DIR"/shared/storage/{app/private,framework/cache,framework/sessions,framework/views,logs}
touch "$APP_DIR/shared/.env" && chown "$APP_USER:$APP_USER" "$APP_DIR/shared/.env" && chmod 600 "$APP_DIR/shared/.env"

# The database is reached through MySQL Router on this server: port 6446 always
# leads to the cluster's primary. The owner types DB_PASSWORD.
id mysqlrouter >/dev/null 2>&1 || adduser --system --group --no-create-home --home /nonexistent mysqlrouter
# Releases come from the repository this script was cloned from.
REPO="$(git -C "$(dirname "$0")" -c safe.directory='*' remote get-url origin || true)"
cat > "$APP_DIR/shared/.env" <<ENV
APP_NAME=مدارج
APP_ENV=production
APP_DEBUG=false
APP_URL=https://${DOMAIN}
APP_KEY=
DEPLOY_REPO=${REPO}
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=6446
DB_DATABASE=madarij
DB_USERNAME=madarij
DB_PASSWORD=
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=daily
LOG_LEVEL=warning
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_FROM_ADDRESS=no-reply@${DOMAIN}
MAIL_FROM_NAME=مدارج
MAIL_USERNAME=
MAIL_PASSWORD=
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET=
MADARIJ_TEAM_TWO_FACTOR=false
ENV

# PHP-FPM pool, Apache site, router, queue worker and scheduler.
install -m 644 "$(dirname "$0")/apache.conf" /etc/apache2/sites-available/madarij.conf
sed -i "s/__DOMAIN__/${DOMAIN}/g" /etc/apache2/sites-available/madarij.conf
a2enmod -q proxy_fcgi
a2dissite -q 000-default
a2ensite -q madarij
# PHP allows 2 MB uploads by default; the app accepts research files up to 20 MB
# and training material up to 50 MB.
printf 'upload_max_filesize = 50M\npost_max_size = 60M\nexpose_php = Off\n' > /etc/php/8.5/fpm/conf.d/99-madarij.ini
sed -i 's/^user = .*/user = madarij/; s/^group = .*/group = madarij/' /etc/php/8.5/fpm/pool.d/www.conf
install -m 644 "$(dirname "$0")/madarij-queue.service" /etc/systemd/system/madarij-queue.service
install -m 644 "$(dirname "$0")/madarij-mysqlrouter.service" /etc/systemd/system/madarij-mysqlrouter.service
echo "* * * * * madarij cd $APP_DIR/current && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/madarij
echo "30 2 * * * madarij bash $APP_DIR/current/deploy/backup.sh >> $APP_DIR/logs/backup.log 2>&1" >> /etc/cron.d/madarij
# The app user may reload PHP and restart its worker, nothing else.
cat > /etc/sudoers.d/madarij <<'SUDO'
madarij ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.5-fpm, /usr/bin/systemctl restart madarij-queue
SUDO
chmod 440 /etc/sudoers.d/madarij
visudo -cf /etc/sudoers.d/madarij
systemctl daemon-reload
systemctl enable php8.5-fpm madarij-queue madarij-mysqlrouter
systemctl restart php8.5-fpm
apache2ctl configtest
systemctl restart apache2

echo "Provisioned. Next (docs/deploy.md): connect MySQL Router, certbot --apache -d ${DOMAIN}, database password and mail settings in .env, then deploy.sh."
