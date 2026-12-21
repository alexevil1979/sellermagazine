# Production Deployment Guide (Ubuntu 22.04 / 24.04 + Apache 2.4 + PHP 8.3 + MySQL 8.0)

## 1. System Packages

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y apache2 mysql-server supervisor certbot python3-certbot-apache unzip curl git
sudo apt install -y php8.3 php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd
```

Enable required Apache modules:
```bash
sudo a2enmod rewrite ssl headers proxy_fcgi setenvif
sudo a2enconf php8.3-fpm
sudo systemctl restart apache2 php8.3-fpm
```

## 2. MySQL 8.0 Database (InnoDB + UTF8MB4)

```sql
CREATE DATABASE vaultkey_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'vaultkey_user'@'127.0.0.1' IDENTIFIED BY 'STRONG_RANDOM_PASSWORD';
GRANT ALL PRIVILEGES ON vaultkey_store.* TO 'vaultkey_user'@'127.0.0.1';
FLUSH PRIVILEGES;
```

## 3. Application Setup

```bash
cd /var/www
sudo git clone <YOUR_REPO_URL> vaultkey
cd /var/www/vaultkey

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Edit `.env` for production:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://vaultkey.store`
- `DB_CONNECTION=mysql`, `DB_DATABASE=vaultkey_store`, `DB_USERNAME=vaultkey_user`, `DB_PASSWORD=...`
- `ADMIN_PATH=secure-admin-portal` (recommended custom non-default path)
- `ADMIN_REQUIRE_2FA=true`
- `SEED_ADMIN_EMAIL=admin@vaultkey.store`
- `SEED_ADMIN_PASSWORD=<STRONG_PASSWORD>`
- `FKWALLET_MODE=fk_merchant` (or `fkwallet_direct`), plus real FKWallet/FreeKassa API keys & secret words
- `FKWALLET_VERIFY_IP=true`
- `TELEGRAM_BOT_ENABLED=true`, `TELEGRAM_BOT_TOKEN=...`, `TELEGRAM_ADMIN_CHAT_ID=...`

## 4. Migrations & Production Seeding (No Demo Data)

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link
```
> Note: `DatabaseSeeder` automatically skips `CatalogDemoSeeder` when `APP_ENV=production` so no demo products or test codes are inserted in production.

## 5. Permissions & Caching

```bash
sudo chown -R www-data:www-data /var/www/vaultkey/storage /var/www/vaultkey/bootstrap/cache
sudo chmod -R 775 /var/www/vaultkey/storage /var/www/vaultkey/bootstrap/cache

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan filament:optimize
```

## 6. Apache VirtualHost & Let's Encrypt HTTPS

```bash
sudo cp /var/www/vaultkey/deploy/apache-vhost.conf /etc/apache2/sites-available/vaultkey.conf
sudo a2ensite vaultkey.conf
sudo a2dissite 000-default.conf
sudo apache2ctl configtest
sudo certbot --apache -d vaultkey.store -d www.vaultkey.store
sudo systemctl reload apache2
```

## 7. Cron & Supervisor

```bash
# Install cron entries
sudo cp /var/www/vaultkey/deploy/cron.example /etc/cron.d/vaultkey
sudo chmod 644 /etc/cron.d/vaultkey
sudo chmod +x /var/www/vaultkey/deploy/backup.sh

# Install Supervisor queue worker
sudo cp /var/www/vaultkey/deploy/supervisor-worker.conf /etc/supervisor/conf.d/vaultkey-worker.conf
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start vaultkey-worker:*
```

## 8. FKWallet / FreeKassa Dashboard Configuration

1. Configure **Notification / Result URL** to:
   `https://vaultkey.store/api/v1/webhooks/fkwallet` (HTTP POST)
2. Configure **Success URL** to:
   `https://vaultkey.store/en/payment/return/success`
3. Configure **Fail URL** to:
   `https://vaultkey.store/en/payment/return/fail`
4. Verify your firewall allows inbound HTTPS from FKWallet/FreeKassa official server IPs:
   `168.119.157.136`, `168.119.60.227`, `178.154.197.79`, `51.250.54.238`, `141.133.135.95`.
