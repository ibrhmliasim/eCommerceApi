---
apply: by file patterns
patterns: **/*.php
---

# Laravel rules — headless e-commerce API

Stack: PHP 8.3+, Laravel 13, Sanctum SPA (stateful cookies), MySQL 8, Redis (Predis). Next.js frontend on the same root domain.
Prefer framework-native solutions. Avoid overengineering; optimize only after a proven bottleneck.

## Laravel 13 specifics
- No `Kernel.php`, `RouteServiceProvider`, `EventServiceProvider`. Middleware, exceptions, trusted proxies and CSRF exclusions live in `bootstrap/app.php`.
- Rate limiters (`RateLimiter::for`) and `Model::preventLazyLoading(! app()->isProduction())` go in `AppServiceProvider::boot()`.
- Policies are auto-discovered; do not register them manually.

## Architecture
- Thin controllers: HTTP, FormRequest, DTO creation, Resource response. Nothing else.
- Business logic in Actions (one use case) or Services (orchestration). No repositories, query objects or extra layers without a proven need.
- `declare(strict_types=1);` everywhere. Request data becomes a readonly DTO before reaching Actions/Services; no arrays as implicit structures.
- Use built-ins first: FormRequests, API Resources, Policies, Events, scopes, casts, route model binding, queues, cache, rate limiting.
- Return `Resource` / `Resource::collection($paginator)` so pagination meta and links are kept. Errors use the project's `error_code` structure (`ApiException`); login failure is always generic `auth.failed`.
- Constructor promotion, return types, readonly where it fits. Complete code only: no TODO, placeholders or pseudo-code.
- Comments explain WHY, never WHAT.

## Database
- `DB::transaction()` for multi-table writes. No queries in loops; eager load (`with`/`load`); no `SELECT *`; paginate (cursor for large sets).
- No raw SQL unless unavoidable. Never put user input into `whereRaw`/`orderByRaw`/`groupByRaw`. Sorting and filtering only through a whitelist of columns.
- Soft deletes: do not add `deleted_at IS NULL` manually; no `withTrashed()` without a business reason.
- Migrations must be reversible (`down()`) and production-safe. Money columns are DECIMAL, currency JPY.

## Security
- Auth is Sanctum SPA cookies only (HttpOnly, Secure, SameSite). Never `createToken()`, Bearer, Passport or JWT; never tokens in localStorage.
- Regenerate the session on login; invalidate it and regenerate the CSRF token on logout. Respond with JSON/204, not redirects.
- Ownership: reach user data via `$request->user()->relation()` or Policies; nested routes use `Route::scopeBindings()`. Never load user-owned records by bare id (IDOR).
- Mass assignment: explicit `$fillable`; `role` is never fillable; never `$request->all()` — use `validated()` or the DTO.
- Never trust client data. Resources whitelist output fields; `$hidden` covers `password` and `remember_token`.
- CSRF exclusions only for signed payment webhooks (verify signature, stay idempotent via `payments.idempotency_key`). Never exclude `api/*`.
- Throttle with named limiters (Redis). Secrets come from env through `config()`; never call `env()` outside config files.

## Redis, queues, deployment
- Redis for cache, sessions, queues, throttling. Cache expensive reads; invalidate on model events.
- Jobs are idempotent with retries and backoff; sensitive payloads implement `ShouldBeEncrypted`.
- Stateless and Docker-ready: no local-disk persistence (uploads go to an S3-compatible disk), logs to stderr, config from env.
