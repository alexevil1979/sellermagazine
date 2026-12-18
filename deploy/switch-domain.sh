#!/usr/bin/env bash
set -euo pipefail

# Isolated domain + Let's Encrypt SSL setup for /var/www/sm.1tlt.ru
# Usage: sudo bash deploy/switch-domain.sh yourdomain.com [admin@yourdomain.com]

if [[ $# -lt 1 ]]; then
  echo "Usage: $0 <domain.com> [admin_email]"
  exit 1
fi

DOMAIN="$(echo "$1" | tr '[:upper:]' '[:lower:]' | sed 's|^https\?://||; s|/.*$||')"
ADMIN_EMAIL="${2:-admin@${DOMAIN}}"
APP_DIR="${APP_DIR:-/var/www/sm.1tlt.ru}"
PHP_BIN="${PHP_BIN:-/usr/bin/php8.2}"
PHP_FPM_SOCK="${PHP_FPM_SOCK:-/run/php/php8.2-fpm.sock}"

echo "=== Switching store to domain: ${DOMAIN} ==="

SERVER_IP="$(curl -s --max-time 5 https://api.ipify.org || true)"
DOMAIN_IP="$(getent ahostsv4 "${DOMAIN}" | awk 'NR==1{print $1}' || true)"

if [[ -z "${DOMAIN_IP}" ]]; then
  echo "ERROR: Domain ${DOMAIN} does not resolve to any IPv4 address yet. Add an A record -> ${SERVER_IP} first."
  exit 1
fi

if [[ -n "${SERVER_IP}" && "${DOMAIN_IP}" != "${SERVER_IP}" ]]; then
  echo "ERROR: ${DOMAIN} resolves to ${DOMAIN_IP}, but this VPS public IP is ${SERVER_IP}."
  exit 1
fi

VHOST_PATH="/etc/apache2/sites-available/${DOMAIN}.conf"
cat > "${VHOST_PATH}" <<APACHE
<VirtualHost *:80>
    ServerName ${DOMAIN}
    ServerAlias www.${DOMAIN}
    DocumentRoot ${APP_DIR}/public

    <Directory ${APP_DIR}/public>
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <FilesMatch "^\.">
        Require all denied
    </FilesMatch>

    <FilesMatch "\.php$">
        SetHandler "proxy:unix:${PHP_FPM_SOCK}|fcgi://localhost"
    </FilesMatch>

    ErrorLog \${APACHE_LOG_DIR}/${DOMAIN}-error.log
    CustomLog \${APACHE_LOG_DIR}/${DOMAIN}-access.log combined
</VirtualHost>
APACHE

a2ensite "${DOMAIN}.conf"

if ! apache2ctl configtest; then
  echo "ERROR: apache2ctl configtest failed; rolling back ${DOMAIN}.conf"
  a2dissite "${DOMAIN}.conf" || true
  rm -f "${VHOST_PATH}"
  exit 1
fi

systemctl reload apache2

CERTBOT_DOMAINS=(-d "${DOMAIN}")
WWW_IP="$(getent ahostsv4 "www.${DOMAIN}" | awk 'NR==1{print $1}' || true)"
if [[ -n "${WWW_IP}" && "${WWW_IP}" == "${DOMAIN_IP}" ]]; then
  CERTBOT_DOMAINS+=(-d "www.${DOMAIN}")
fi

certbot --apache --non-interactive --agree-tos --email "${ADMIN_EMAIL}" --redirect "${CERTBOT_DOMAINS[@]}"

cd "${APP_DIR}"
sed -i "s|^APP_ENV=.*|APP_ENV=production|" .env
sed -i "s|^APP_DEBUG=.*|APP_DEBUG=false|" .env
sed -i "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" .env
sed -i "s|^STORE_BRAND_DOMAIN=.*|STORE_BRAND_DOMAIN=\"${DOMAIN}\"|" .env

${PHP_BIN} artisan tinker --execute="app(\\App\\Services\\Settings\\SettingsService::class)->set('store.brand_domain', '${DOMAIN}', 'store');"
${PHP_BIN} artisan config:cache
${PHP_BIN} artisan route:cache
${PHP_BIN} artisan view:cache
${PHP_BIN} artisan store:prepare-production

echo "=== Done! Site is live at https://${DOMAIN} ==="
echo "FreeKassa / FKWallet Result URL:  https://${DOMAIN}/api/v1/webhooks/fkwallet"
echo "FreeKassa Success URL:            https://${DOMAIN}/en/payment/return/success"
echo "FreeKassa Fail URL:               https://${DOMAIN}/en/payment/return/fail"
