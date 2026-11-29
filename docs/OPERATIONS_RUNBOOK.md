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

## Release and leakage checks

Before release, run the full test/build gate and scan `public/build`, rendered HTML/JSON, and application logs for secret values and forbidden fields. Store only request ID, opaque conversation/user hashes, latency, status class, outcome, model, and token counts. Never log prompt, user message, serialized context, phone, address, email, API key, provider body, or stack trace.
