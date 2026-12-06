---
apply: manually
---

# Laravel security extras, testing and verification

Attach manually when working on auth, checkout, payments, uploads, tests or before a PR.
Complements `laravel.md`; do not repeat its rules.

## Security extras
- Passwords: set `Password::defaults()` once in `AppServiceProvider`. `uncompromised()` calls an external API during registration, so enable it only if that dependency is acceptable.
- Password reset: known email, unknown email and broker throttle all return the same 200 (`auth.reset_link_sent`); the IP-level `throttle` middleware may still return 429. Invalidate all sessions on password change (mechanism depends on the session driver, see ADR-9).
- Webhooks: verify the gateway signature, return 2xx quickly, process via queue, dedupe by idempotency key.
- Uploads (product images): `image` + `mimes:jpg,jpeg,png,webp` (no SVG) + `max` + `dimensions`. Generate the filename server-side. Store on a private/S3 disk and authorize before issuing `temporaryUrl()`.
- Jobs: `retryUntil()` and `RateLimited` middleware for payment-related jobs. Card data never touches our server; gateway tokens/ids only.
- Security log channel: structured output to stderr. Log event name, user id, IP; no passwords, tokens or other PII.
- Headers: `X-Content-Type-Options` and `Referrer-Policy` at Nginx / Next.js. No CSP middleware for a JSON API; `X-XSS-Protection` is obsolete.
- Production config: `APP_DEBUG=false`, `APP_KEY` set, trusted proxies set via `trustProxies` in `bootstrap/app.php` from an explicit env list (`TRUSTED_PROXIES`), not `*`, CORS with an exact origin and `supports_credentials`.

## Testing
- Run DB tests on MySQL (docker service) locally and in CI: ENUM, JSON, CHECK and UNIQUE-with-NULL behave differently in SQLite. SQLite only for tests that do not depend on DB-specific behavior. Use `RefreshDatabase`.
- Authenticate with `actingAs($user)`. No `createToken()` / `withToken()`. Feature tests skip CSRF by default; verify the real CSRF-cookie/session handshake in an E2E run against the Docker stack, not in PHPUnit.
- Use factories with states instead of repeated manual `create()` calls. Name tests by behavior: `test_user_cannot_view_another_users_order`.
- Priority order: authorization boundaries (user A vs user B on cart, order, address: 404 via scoped bindings, 403 for a policy denial on a visible resource), validation errors (assert both HTTP status and `error_code`), checkout and payment state transitions, idempotency, transaction rollback.
- Fakes: `Http::fake` for the payment gateway, plus `Queue`, `Mail`, `Notification`, `Event`, `Storage`. Mock only service boundaries.
- Do not test framework internals or private methods. No coverage quotas; cover critical paths: auth, cart, checkout, payments.

## Verification before merge or deploy
Add to `composer.json` and reuse in CI:

```json
"scripts": {
    "verify": [
        "pint --test",
        "@php artisan test",
        "@composer audit"
    ]
}
```

- Before deploy run `php artisan migrate --pretend` (shows SQL only; destructive or large-table migrations also need a rollback plan and a trial run on a prod-like copy) and `php artisan config:cache` (surfaces `env()` calls outside config files).
