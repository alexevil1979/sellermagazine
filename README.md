# VaultKey Digital — International Digital Goods Store + CRM

Independent international digital goods e-commerce platform, CRM, and payment processing system built with **PHP 8.2/8.3+, Laravel 11, Filament 3, MySQL 8.0 (InnoDB/UTF8MB4), Bootstrap 5, and Apache 2.4**.

## Key Features

- **Public Storefront (`/{locale}/...`)**: Dark gaming responsive UI on Blade + Bootstrap 5 + Fetch API across **6 languages** (`en`, `ru`, `zh`, `tr`, `fa`, `ar`) with automatic RTL (`dir="rtl"`) for Persian & Arabic, USD pricing, real inventory counts, Schema.org `Product` JSON-LD, `sitemap.xml`, `robots.txt`, GA4 & Google Search Console integration.
- **Orders & Checkout**: Full lifecycle state machine (`NEW → PENDING_PAYMENT → PAID → PROCESSING → DELIVERED`, plus `PAYMENT_FAILED`, `CANCELLED`, `REFUND_PENDING`, `REFUNDED`, `MANUAL_REVIEW`), tokenized order lookup, and customer cabinet.
- **FKWallet.io Integration (`App\Services\Payments\FKWalletService`)**: Supports `fk_merchant` and `fkwallet_direct` modes, cryptographic signature verification, IP whitelist, pessimistic locking & idempotency, immutable `payment_events` log, and scheduled reconciliation (`payments:sync-pending`). See [docs/FKWALLET_INTEGRATION.md](docs/FKWALLET_INTEGRATION.md).
- **Digital Delivery (`DigitalDeliveryService`)**:
  - **Mode A (Automatic)**: Atomic `FOR UPDATE` allocation from AES-256 encrypted `digital_inventory`, fallback to `MANUAL_REVIEW` + admin alert if exhausted.
  - **Mode B (Manual)**: Operator review and verified code assignment inside Filament CRM.
- **CRM & Filament 3 Admin Panel (`/admin`)**: 5 RBAC roles (`Super Admin`, `Administrator`, `Manager`, `Support`, `Accountant`), mandatory TOTP 2FA + recovery codes, optional IP allowlist, real DB-only analytics dashboard (`is_demo = false`), CSV reports, suppliers & purchases, refunds, support tickets, and append-only Audit Log.
- **Notifications**: Email + Telegram Bot API across registration, order creation, payment, delivery, refunds, and support tickets, with CRM resend support.

## Local Setup & Testing

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan test
```

For Ubuntu 22.04/24.04 production installation, follow [DEPLOY.md](DEPLOY.md).
