# FKWallet.io Integration Guide

Implementation: `App\Services\Payments\FKWalletService` (`app/Services/Payments/FKWalletService.php`)
Webhook Endpoint: `POST /api/v1/webhooks/fkwallet` (`api.v1.webhooks.fkwallet`)

## 1. Architecture & Supported Modes

Based on the official FKWallet API v1 documentation (`https://api.fkwallet.io/v1/`), `api.fkwallet.io/v1/` is a wallet/payout/POS API rather than an acquiring checkout page generator, whereas merchant checkout links (`pay_url` / SCI `https://pay.fk.money/`) and Result URL callbacks for e-commerce stores operate via the FreeKassa Merchant API (`https://api.fk.life/v1`).

`FKWalletService` supports **two configurable modes** via `.env` (`FKWALLET_MODE`) and CRM Settings (`payments.fkwallet_mode`):

1. **`fk_merchant` (Default for e-commerce):**
   - **Create Payment:** `POST https://api.fk.life/v1/orders/create` (HMAC-SHA256 `signature` over `ksort` pipe-joined values using `FREEKASSA_API_KEY`), or fallback to signed SCI URL `https://pay.fk.money/?m=...&oa=...&currency=USD&o=...&s=...` (`md5(shop_id:amount:secret1:currency:order_number)`).
   - **Check Status:** `POST https://api.fk.life/v1/orders` (server-to-server status verification).
   - **Webhook Verification:** `MD5("{MERCHANT_ID}:{AMOUNT}:{SECRET_WORD_2}:{MERCHANT_ORDER_ID}")` verified via `hash_equals()`, plus strict `MERCHANT_ID` check and amount comparison (`bccomp`). Returns exact body `YES` on `200 OK`.
2. **`fkwallet_direct` (Direct FKWallet API v1 `https://api.fkwallet.io/v1/`):**
   - **Request Auth:** `Authorization: Bearer $sign`, where `$sign = hash('sha256', $rawJsonBody . $privateKey)` for POST and `$sign = hash('sha256', $privateKey)` for GET requests without body.
   - **Supported Official Wallet Endpoints:**
     - `GET /{public_key}/balance` (`getWalletBalance()`)
     - `GET /{public_key}/history` (`getWalletHistory()`)
   - **Webhook Verification (`form-data`):** Removes `sign`, runs `ksort($payload)`, verifies `hash('sha256', implode('|', $payload) . $privateKey)` using `hash_equals()`, validates `status === 1` (`Done`), and validates amount >= order total.

## 2. Security Guarantees

- **Client Redirects Untrusted:** `GET /{locale}/payment/return/{success|fail}` never marks an order as paid. Only cryptographically verified webhooks or server-to-server status checks transition orders to `PAID`.
- **IP Whitelist:** Official FK server IPs enforced when `FKWALLET_VERIFY_IP=true`:
  - `168.119.157.136`
  - `168.119.60.227`
  - `178.154.197.79`
  - `51.250.54.238`
  - `141.133.135.95`
- **Idempotency & Concurrency:** Webhook processing acquires pessimistic row locks (`SELECT ... FOR UPDATE`) on `orders` and `payments`, checks `provider_transaction_id` uniqueness and current order/payment state, logs `duplicate_ignored`, and returns `200 YES` without triggering duplicate digital delivery.
- **Full Auditability:** Every outbound request, response, status poll, rejection, and verified callback is persisted in `payment_events` with scrubbed headers.

## 3. Refunds

`api.fkwallet.io/v1/` does not expose a direct automated customer-payment reversal endpoint in its public specification (refunds/disputes in FKWallet are handled via Buyer Protection / Arbitration or manual payout). Therefore:
- Customers submit refund requests in their account cabinet (`RefundStatus::Requested`).
- Accountants / Administrators review, approve, reject, or record completed refunds (`provider_refund_id`, `decision_notes`, full JSON `history`) inside Filament CRM.
