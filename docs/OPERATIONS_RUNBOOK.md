# PetStation Operations Runbook

## Gemini chatbot

### Configure or rotate the API key

1. Create a Gemini API key restricted to the Gemini API and the intended production environment.
2. Set `GEMINI_API_KEY` in the deployment secret store or server `.env`. Never put the real value in Git, Blade, JavaScript, Vite variables, tickets, or chat logs.
3. Keep `GEMINI_MODEL`, `GEMINI_BASE_URL`, `GEMINI_TIMEOUT`, `GEMINI_CONNECT_TIMEOUT`, and `GEMINI_MAX_OUTPUT_TOKENS` aligned with `.env.example` unless a reviewed change is required.
4. Run `php artisan config:clear` and then `php artisan config:cache` after updating the secret.
5. Send one non-sensitive smoke-test question and confirm the structured log reports a `2xx` outcome without message content or PII.
6. Revoke the previous key only after the new key passes the smoke test. If leakage is suspected, disable chat first, revoke immediately, rotate the key, purge affected logs, and review build/response artifacts.

### Enable or disable without a deployment

Set `GEMINI_CHAT_ENABLED=false`, then refresh the Laravel config cache. The API returns a stable `503` response and the widget switches to storefront, Spa, and owned-order quick links without an input box. Set it back to `true` and refresh the config cache to restore chat.

To change the model, update `GEMINI_MODEL`, refresh the config cache, and run a smoke test. Do not silently fall back to another model when the provider reports `404`.

### Provider overload or outage (429/503/timeouts)

- Check structured `Gemini chat provider result` and `Chat request completed` events by status class, outcome, and latency. Logs must never be searched or grouped by conversation text.
- A rise in `429` means quota or provider throttling: keep retries bounded, inspect quota, and leave the safe fallback active.
- A rise in `503` or timeouts means provider degradation: set `GEMINI_CHAT_ENABLED=false` if sustained and use the widget quick links until recovery.
- A rise in provider `401/403` indicates a key or API restriction problem. Rotate or correct the key; never paste it into logs.
- A rise in provider `404` indicates model availability/configuration drift. Verify `GEMINI_MODEL`; do not change models silently.
- Session chat history is server-side only. Users can purge it with “Xóa lịch sử”; logging out or session expiry also removes it.

## VNPay order expiration scheduler

Production must run Laravel Scheduler continuously. Use one of these supported patterns:

```bash
php artisan schedule:work
```

or invoke `php artisan schedule:run` once per minute from the operating system scheduler. Verify with `php artisan schedule:list`. The registered `orders:expire-vnpay` command runs every minute with overlap protection and idempotently releases stock and voucher usage for expired unpaid VNPay orders.

For an incident check, run `php artisan orders:expire-vnpay` manually once and review its summary. Re-running it must not release stock or voucher usage twice.

## VietQR real-time balance webhook (SePay / Casso)

### Environment variables

Configure the receiving bank account and webhook secret in the production `.env` (never commit real secrets to Git or `.env.example`):

```dotenv
VIETQR_BANK_ID=MB
VIETQR_ACCOUNT_NO=0123456789
VIETQR_ACCOUNT_NAME="PETSTATION VIETNAM"
VIETQR_TEMPLATE=compact2
VIETQR_WEBHOOK_PROVIDER=sepay # sepay | casso | auto
VIETQR_WEBHOOK_SECRET=<strong-random-secret>
```

After updating `.env`, run `php artisan config:clear` and `php artisan config:cache`.

### Webhook endpoint and provider setup

- **Production Webhook URL:** `https://<domain>/webhooks/vietqr` (HTTP `POST`, exempt from CSRF verification, throttled at 120 requests/minute).
- **SePay configuration:**
  1. In SePay Dashboard → **Webhooks**, create a webhook pointing to `https://<domain>/webhooks/vietqr`.
  2. Set **Kiểu chứng thực (Authentication)** to **API Key**, and set the secret equal to `VIETQR_WEBHOOK_SECRET`. SePay sends header `Authorization: Apikey <VIETQR_WEBHOOK_SECRET>` (Bearer is also accepted).
  3. Enable incoming transfer notifications (`transferType = "in"`). Outgoing transfers are ignored automatically.
- **Casso configuration:**
  1. Set `VIETQR_WEBHOOK_PROVIDER=casso` (or `auto` if supporting both providers during migration).
  2. In Casso Dashboard → **Webhook**, set URL to `https://<domain>/webhooks/vietqr`.
  3. Set **Secure Token** equal to `VIETQR_WEBHOOK_SECRET`. Casso sends header `secure-token: <VIETQR_WEBHOOK_SECRET>` (header `X-Webhook-Secret` is also accepted).
  4. Only positive-amount incoming transactions (`amount > 0`) are processed.

### Transfer memo structure & matching rules

- VietQR QR codes generated for **Orders** and **Spa deposits** automatically embed `addInfo` with the exact reference code:
  - **E-commerce Orders:** `PS-YYYYMMDD-XXXX` (e.g. `PS-20261215-0001`). Matching is case-insensitive and also tolerates bank memos stripped of hyphens (`PS202612150001`).
  - **Spa Appointments (30% deposit):** `SPA-YYYYMMDD-XXXX` (e.g. `SPA-20261216-4321`, or `SPA202612164321`).
- **Amount & idempotency rules:**
  - Transfer amount must be `>= order.total_amount` (for orders) or `>= appointment.deposit_amount` (for Spa bookings). Underpayments are logged as warnings and **not** marked paid.
  - Duplicate webhook deliveries or repeated bank transaction references (`payment_transaction_ref`) return HTTP `200 OK` (`{"success": true, "message": "Already processed"}`) without double-processing.
  - Client checkout/confirmation pages poll `GET /orders/{order}/payment-status` and `GET /spa/appointments/{appointment}/payment-status` every 4.5 seconds (pausing when the tab is hidden, stopping after 15 minutes) to refresh the UI automatically.
  - If a customer mistypes the transfer memo, Staff/Admin can still use the manual **Đã nhận tiền VietQR** / **Xác nhận tiền cọc** fallback button in the Admin panel.

### Inspecting reconciliation logs

Check `storage/logs/laravel.log` for structured events (no webhook secrets or customer PII are logged):

- `VietQR webhook confirmed order payment` — automatic order reconciliation (`order_code`, `amount`, `transaction_ref`, `provider`).
- `VietQR webhook confirmed appointment deposit` — automatic Spa deposit reconciliation (`booking_code`, `amount`, `transaction_ref`, `provider`) plus an `appointment_payment_events` row (`event_type = deposit_reconciled_webhook`).
- `VietQR webhook underpayment for order` / `VietQR webhook underpayment for appointment deposit` — customer transferred less than required (`expected_amount` vs `received_amount`); follow up manually.
- `VietQR webhook ignored: ...` — non-matching memo, cancelled order/appointment, or non-VietQR payment method.

## Release and leakage checks

Before release, run the full test/build gate and scan `public/build`, rendered HTML/JSON, and application logs for secret values and forbidden fields. Store only request ID, opaque conversation/user hashes, latency, status class, outcome, model, and token counts. Never log prompt, user message, serialized context, phone, address, email, API key, provider body, or stack trace.
