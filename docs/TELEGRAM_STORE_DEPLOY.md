# VaultKey Digital — Telegram Store & Mini App Launch Guide

## 1. Architecture Overview

The Telegram Store runs directly on top of the existing Laravel 11 VaultKey Digital backend with **zero duplicate product, stock, order, or payment databases**:

- **Native Telegram Bot** (`POST /api/v1/webhooks/telegram`): main menu, dynamic catalog navigation, search, eSIM filters, persistent cart, resumable checkout, order tracking/linking, help guides, support tickets with screenshots, and RBAC-protected admin console.
- **Telegram Mini App** (`GET /tg-app` + `/api/v1/tg/*`): Dark Digital Vault visual storefront authenticated strictly via server-verified Telegram WebApp `initData` HMAC-SHA256 signatures.
- **Shared Core Backend**: `CatalogQueryService`, `OrderService`, `FKWalletService`, `DigitalDeliveryService`, `DigitalInventoryService` (AES-256), `GuideRepository`, `NotificationService`, `DashboardMetricsService`, `AuditLogService`.

## 2. Database Migration

```bash
php artisan migrate --force
```

Adds additive columns (`telegram_user_id`, `telegram_username`, `source`, `idempotency_key`, `attachment_path`) and 3 Telegram-specific tables: `telegram_users`, `telegram_cart_items`, `telegram_analytics_events`.

## 3. Environment Variables (`.env`)

Secrets are NEVER stored in source code or DB settings:

```env
TELEGRAM_BOT_ENABLED=true
TELEGRAM_BOT_TOKEN=<token from @BotFather>
TELEGRAM_BOT_USERNAME=<your_bot_username_without_at>
TELEGRAM_WEBHOOK_SECRET=<random 32+ char secret>
TELEGRAM_MINI_APP_URL=https://vaultkeydigital.com/tg-app
TELEGRAM_ADMIN_CHAT_ID=<admin group or user chat id>
TELEGRAM_ADMIN_IDS=<comma-separated Telegram IDs linked to active CRM users>
TELEGRAM_INIT_DATA_TTL=86400
TELEGRAM_RATE_LIMIT=60
```

Also ensure existing `FKWALLET_*` / `FREEKASSA_*` variables are configured in `.env`.

## 4. BotFather Configuration

1. Create bot via `@BotFather` → `/newbot`. Copy the token to `TELEGRAM_BOT_TOKEN`.
2. `/setdescription` — short international description of VaultKey Digital.
3. `/setuserpic` — upload the VaultKey Digital logo.
4. Configure Mini App domain via `/newapp` or `/mybots` → Bot Settings → Menu Button pointing to `https://vaultkeydigital.com/tg-app`.
5. Link each authorized administrator's `telegram_user_id` on their active `users` record in Filament CRM / DB and add their ID to `TELEGRAM_ADMIN_IDS`.

## 5. Register Webhook & Commands

```bash
php artisan config:cache
php artisan route:cache
php artisan telegram:setup-webhook
php artisan telegram:webhook-info
```

To remove the webhook:
```bash
php artisan telegram:setup-webhook --delete
```

## 6. Start / Restart Services

```bash
sudo systemctl reload apache2
sudo systemctl restart php8.3-fpm
sudo supervisorctl restart vaultkey-worker:*
```

## 7. Security Checklist

- `TELEGRAM_WEBHOOK_SECRET` enforced via `X-Telegram-Bot-Api-Secret-Token` + `hash_equals()`.
- Duplicate Telegram `update_id` values rejected idempotently via cache lock.
- Every Mini App API call requires valid HMAC-SHA256 `X-Telegram-Init-Data` with TTL verification.
- `/tg-app` uses `Content-Security-Policy: frame-ancestors https://web.telegram.org https://*.telegram.org;`; all other routes preserve `X-Frame-Options: SAMEORIGIN`.
- Plaintext digital codes are **never** sent in Telegram chat messages, logs, analytics, or admin bot screens.
- Payment status changes strictly via cryptographically verified FKWallet webhooks or server status sync.

## 8. Backup & Monitoring

- `deploy/backup.sh` dumps the entire MySQL database, automatically covering `telegram_users`, `telegram_cart_items`, and `telegram_analytics_events`.
- Monitor webhook delivery via `php artisan telegram:webhook-info`.
- Monitor errors in `storage/logs/laravel.log` and payment events in Filament CRM (`Payment Events`, `Notification Logs`, `Audit Log`).
