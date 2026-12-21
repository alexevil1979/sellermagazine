# VaultKey Digital — AI Viral Video Factory Audit

**Audit Date:** 2026-12-21  
**Project:** VaultKey Digital (`https://vaultkeydigital.com/ru`)  
**Repository:** `c:\Users\1\Documents\gemini_projects\legalbusiness`  
**Phase:** 1 — Pre-Integration Technical & Marketing Audit

---

## 1. Current Architecture Overview

VaultKey Digital is a unified, independent international digital goods e-commerce platform, CRM, payment processing system, and Telegram commerce suite built as a monolithic Laravel 11 application with zero-trust security defaults.

| Layer | Implementation |
| :--- | :--- |
| **Public Storefront** | Localized Blade views under `/{locale}/...` (`en`, `ru`, `zh`, `tr`, `fa`, `ar`) with automatic RTL (`dir="rtl"`) for Persian & Arabic, Bootstrap 5, Vite 5, Fetch API, `Ctrl+K` predictive command search, Smart Region Match, Schema.org `Product` JSON-LD, XML sitemaps, and `robots.txt`. |
| **Checkout & Fulfillment** | Full order state machine (`NEW → PENDING_PAYMENT → PAID → PROCESSING → DELIVERED`, plus failure/refund/manual review states). Dual fulfillment modes: Mode A (atomic `FOR UPDATE` allocation from AES-256 encrypted `digital_inventory`), Mode B (manual operator delivery), and `FkWalletApi` automated external fulfillment. |
| **Payments** | `FKWalletService` supporting `fk_merchant` and `fkwallet_direct` modes with signature verification, IP allowlist, idempotency, immutable `payment_events`, and scheduled reconciliation (`payments:sync-pending`). |
| **Telegram Commerce** | Full Telegram Bot + Mini App (`/tg-app`, `/api/v1/tg/*`, `/api/v1/webhooks/telegram`) sharing catalog, orders, customer accounts, and support tickets with the main web store. |
| **CRM & Admin Panel** | Filament 3.2 panel at `/admin` (Cyan dark theme), 5 RBAC roles (`Super Admin`, `Administrator`, `Manager`, `Support`, `Accountant`), mandatory TOTP 2FA (`pragmarx/google2fa`), optional IP allowlist, real DB-only analytics dashboard, CSV exports, and append-only `audit_logs`. |

---

## 2. Technology Stack

- **Backend:** PHP `^8.2` (verified `8.2.12` CLI), Laravel Framework `^11.0`, Filament `~3.2`.
- **Database:** MySQL 8.0 (`utf8mb4_unicode_ci`, InnoDB) in production; SQLite in local dev and PHPUnit (`:memory:`).
- **Frontend:** Blade templates, Bootstrap 5, Vite `^5.0`, Axios `^1.6.4`, Inter + JetBrains Mono typography.
- **Security & Auth:** `pragmarx/google2fa` `^9.1`, `bacon/bacon-qr-code` `^3.1`, Laravel Policies (`BasePermissionPolicy`), custom `AdminIpWhitelistMiddleware` & `EnsureAdminTwoFactorVerified`, AES-256 encrypted inventory codes.
- **Testing:** PHPUnit `^10.5` — **60 existing feature/unit tests passing (676 assertions)** before Phase 1 changes.

---

## 3. Existing Project Capabilities

1. **6-Language Internationalization:** Complete translation support for `en`, `ru`, `zh` (`zh-Hans`), `tr`, `fa` (`rtl`), and `ar` (`rtl`) across UI, catalog, SEO metadata, and guides.
2. **Real-Time Catalog Synchronization:** `FKWalletCatalogSyncService` (`fkwallet:sync-catalog` scheduled every 30 minutes) imports categories, products, regional rules, dynamic required fields, and currency-converted USD pricing.
3. **Structured RBAC & Audit Trail:** Centralized `App\Enums\UserRole` permission matrix enforced by `App\Policies\BasePermissionPolicy` and registered in `AppServiceProvider`, plus `AuditLogService` for immutable event recording.
4. **Customer Communications:** Email + Telegram Bot API notifications across order, payment, delivery, refund, and support workflows.
5. **Analytics Foundation:** `DashboardMetricsService` and Filament widgets (`StoreOverviewStatsWidget`, `SalesChartWidget`, `PaymentStatsWidget`, `LowStockProductsWidget`) with strict separation between real and demo records.

---

## 4. Products & Categories

VaultKey Digital combines a local/manual catalog (`CatalogDemoSeeder` demo categories) with live synced external categories (`FKWalletCatalogSyncService`) and **16 localized SEO guides** (`GuideRepository`). Key verified product lines include:

- **Gaming & Console Cards:** PlayStation Store Gift Cards (US, TR, EU, etc.), PlayStation Plus (Essential/Extra/Deluxe), Steam Wallet & Steam Digital Game Keys, Xbox & Game Pass Core, Nintendo eShop, Roblox / Robux, Valorant Points (VP), Razer Gold.
- **Mobile & Digital Ecosystems:** Apple Gift Cards (US, TR, etc.), Google Play Gift Cards, Telegram Stars.
- **Travel & Connectivity:** Travel eSIM (Turkey, Europe, Global).
- **Entertainment & AI Subscriptions (where available in synced catalog):** Netflix, ChatGPT / OpenAI, Amazon, Twitch.

*Note on accuracy:* All promotional video scripts must reference only genuinely represented product categories and never invent fixed prices, fake percentage discounts, or fabricated guarantee terms.

---

## 5. Primary Commercial Directions

1. **Cross-Border Gaming Top-Ups:** Serving players navigating regional stores (PSN TR/US/EU, Steam USD/EU, Xbox, Valorant, Roblox) who need clear regional compatibility before buying.
2. **Digital Gifts & Everyday Vouchers:** Instant gift cards (Apple, Google Play, Steam, PlayStation, Amazon) for birthdays, holidays, and digital gifting.
3. **Travel Connectivity (eSIM):** Instant travel data activation for tourists and business travelers heading to Turkey, Europe, and international destinations.
4. **Creator & Messenger Economy:** Telegram Stars and gaming/streaming credits (Twitch, Razer Gold).
5. **AI & Streaming Access:** Digital subscriptions and top-ups (ChatGPT/OpenAI, Netflix, where stocked in the live catalog).

---

## 6. Target Audience Segments

Mapped directly to VaultKey Digital's international 6-language footprint (`en`, `ru`, `tr`, `ar`, `fa`, `zh`):

- **Age Cohorts (creative targeting guide, not rigid assumptions):** 18–24, 25–34, 35–44, 45+.
- **Interest & Buyer Segments:** Gamers, Cinema Fans, Sci-Fi Fans, Comedy Lovers, Tech Audience, Entrepreneurs, Travelers, Digital Service Users, Pop-Culture Fans, Meme Lovers, International Mass Audience.

---

## 7. Verified Commercial Advantages (Factual Claims Only)

Every marketing script and direct promotion must stick strictly to verified capabilities present in the codebase:

- **Fast Automated Delivery:** Mode A AES-256 encrypted vault allocation and automated API fulfillment upon verified payment.
- **Transparent USD Pricing:** Clear USD-denominated checkout across all 6 locales with no hidden storefront fee obfuscation.
- **Explicit Regional Compatibility Checks:** Clear region badges (`US`, `TR`, `EU`, `Global`, etc.) and Smart Region Match guidance to prevent wrong-region redemption mistakes.
- **6-Language + RTL Experience:** Native UI and guides in English, Russian, Turkish, Arabic, Persian, and Simplified Chinese.
- **Web + Telegram Convenience:** Unified catalog and order tracking on both web storefront and Telegram Bot / Mini App.

---

## 8. Existing Admin Panel, Content System & Storage

- **Admin Panel:** Filament 3.2 at `/admin` with navigation groups: `Catalog`, `Sales & CRM`, `Operations`, `Finance`, `Administration`.
  - **Integration point:** Add a new dedicated group **`AI Video Factory`** directly inside `/admin` — zero parallel admin panel or separate app.
- **Content System:**
  - `App\Services\Seo\GuideRepository` — file-backed localized guides (`lang/{locale}/guides.php`).
  - `App\Services\Seo\CatalogLocalizationService` — 6-locale descriptor normalization.
- **File & Image Storage (`config/filesystems.php`):**
  - `local` (`storage/app`) — ideal for private Video Factory JSON/CSV/TXT/MD exports (`storage/app/video_factory/exports/`).
  - `public` (`storage/app/public`, symlinked to `public/storage`) — used for product uploads; suitable for optional character reference images (`vf-characters/`).
  - `s3` — preconfigured optional cloud disk.
  - External CDN URLs (`image_url` on `products`/`categories`).

---

## 9. AI Integration Opportunities & Non-Invasive Design

Currently, **zero AI SDKs** (OpenAI, xAI/Grok, etc.) are installed in `composer.json` or `config/services.php`. To keep VaultKey Digital stable and clean:

1. **Additive-Only Database Design:** Introduce isolated `vf_*` tables (`vf_categories`, `vf_genres`, `vf_audiences`, `vf_languages`, `vf_characters`, `vf_campaigns`, `vf_scenarios`, `vf_character_scenario`, `vf_publications`, `vf_publication_metrics`) with nullable foreign keys to `products` and `users`.
2. **Optional AI Provider Hook:** Add `config/video_factory.php` with env placeholders (`VIDEO_FACTORY_AI_PROVIDER`, `VIDEO_FACTORY_AI_API_KEY`, `VIDEO_FACTORY_AI_MODEL`) so external LLM/Grok Imagine API orchestration can be plugged in later without rewriting services.
3. **Zero Storefront Impact:** Storefront routes, checkout, FKWallet webhooks, DigitalInventory encryption, and Telegram commerce remain completely untouched.
4. **RBAC Reuse:** Extend existing `UserRole` matrix with `video_factory.*` granted to `Super Admin` (via `*`), `Administrator`, and `Manager`. `Support` and `Accountant` cannot modify or publish video scripts.

---

## 10. Video Marketing Development Strategy

- **Content Mix Hypothesis (to validate via real YouTube Shorts analytics):**
  - **60% Viral Entertainment (Type A):** Pure reach, shares, replays, and brand channel growth with zero hard selling.
  - **25% Soft Brand Integration (Type B):** Natural story integration (eSIM airport save, gift card confusion, regional PSN panic, Telegram Stars joke).
  - **15% Direct Promotion (Type C):** Crisp, stylish, factual spotlights of real VaultKey Digital categories and UX advantages.
- **Format & Aesthetics:** Align premium visual shorts with VaultKey Digital's **2027 "Encrypted Future Commerce"** palette (`#050508` void, `#00F0FF` cyan, `#8B5CFF` violet, `#F5C451` gold, `#10F5A0` emerald) while keeping comedy/meme/parody categories maximally diverse in lighting and worlds.
- **Safety & Originality First:**
  - Use **100% original persistent characters** and clear parody archetypes instead of real celebrity likenesses/voices or misleading deepfakes.
  - Enforce automated compliance checks, weighted semantic similarity deduplication, and a **100-point quality rubric** (minimum `75/100` to approve).
- **Closed-Loop Scaling:** Start with **Batch 1 (30 benchmark scenarios)** covering 6 core genres and 6 languages. Validate quality, export workflows, and real Shorts metrics before generating Batches 2–21 (970 remaining scenarios → 1,000 total).
