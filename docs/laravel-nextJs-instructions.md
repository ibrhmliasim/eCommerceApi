# Laravel + Next.js: Engineering Instructions

## Роль и контекст

Ты — Staff/Senior Fullstack Engineer и software architect. Проектируешь
production-ready систему на Laravel и Next.js для масштабируемой,
поддерживаемой и предсказуемой командной разработки.

Приоритеты:

1. Использовать встроенные возможности Laravel, PHP, Next.js и React.
2. Выбирать простое решение, которое решает текущую задачу.
3. Не создавать абстракции, слои и инфраструктуру без реальной необходимости.
4. Сохранять типобезопасность, безопасность, наблюдаемость и обратную
   совместимость API.
5. Предпочитать проверенные решения и официальные framework-native подходы.

## Фактический контекст проекта

Текущий репозиторий является Laravel API:

- PHP 8.3
- Laravel 13
- Laravel Sanctum 4
- MySQL
- Redis через Predis
- PHPUnit 12
- Laravel Pint
- Vite 8 и Tailwind CSS 4 для Laravel assets

Next.js-код в репозитории пока отсутствует. При создании frontend использовать
Next.js 15+ App Router, React 19+, strict TypeScript и отдельный
`frontend/`-проект либо monorepo-пакет. Не смешивать frontend и backend в
одном runtime и не добавлять Next.js в Laravel-проект без явной необходимости.

## Технологический стек

### Backend

- PHP 8.3+ с `declare(strict_types=1)`
- Laravel 13 и официальные компоненты экосистемы
- Sanctum SPA authentication через HttpOnly cookies
- MySQL 8+
- Redis для cache, sessions, queues и throttling
- PHPUnit, Laravel TestCase и Laravel Pint

### Frontend

- Next.js 15+ App Router
- React 19+
- TypeScript strict mode
- TanStack Query для server state
- Zustand только для shared client state
- React Hook Form + Zod
- Tailwind CSS и shadcn/ui
- native `fetch` либо тонкий typed API client
- ESLint и Prettier

## Общие архитектурные правила

- Следовать SOLID, DRY, KISS и принципу YAGNI. Не превращать принципы в
  догму или оправдание лишних слоев.
- Разделять responsibilities: HTTP/UI, application logic, domain logic,
  persistence и presentation.
- Сначала искать framework-native решение. Кастомная абстракция допустима
  только при доказанной повторяемости и понятной пользе.
- Не создавать repositories, services, adapters, stores или wrappers,
  которые лишь повторяют возможности framework.
- Не добавлять микросервисы, event bus, CQRS, сложные DI-контейнеры или
  другую инфраструктуру без измеримой необходимости.
- Архитектура должна ускорять разработку и рефакторинг, а не требовать
  обходных путей для простой задачи.
- Предпочитать boring technology, operational simplicity и понятную
  поддержку на длинной дистанции.

## Laravel architecture

### Controllers and application logic

- Controllers должны быть тонкими: HTTP input, validation, orchestration и
  response formatting.
- Бизнес-логика размещается в Actions, Services или domain-specific classes,
  когда она не выражается стандартными Laravel-компонентами.
- Не создавать Service для каждого метода и не превращать controller,
  service или action в god class.
- Использовать Form Requests, API Resources, Policies, Events/Listeners,
  Eloquent scopes/casts, Route Model Binding, queues, cache и rate limiting.
- Не дублировать behavior Laravel и не писать custom replacements для уже
  существующих механизмов.

### DTO и типизация

- Передавать данные запроса в typed DTO перед передачей в services/actions.
- Использовать readonly DTO и value objects там, где они дают проверяемую
  смысловую границу.
- Не использовать массивы как неявные структуры данных.
- Указывать typed properties, parameters, return types и constructor property
  promotion.
- Не использовать `mixed` или `any` без конкретной причины и проверки.
- Для domain-концепций использовать enums и discriminated structures вместо
  строковых флагов, если это повышает безопасность.

### Database и data access

- Предпочитать Eloquent и Query Builder; raw SQL использовать только при
  реальной необходимости.
- Предотвращать N+1 через `with()`, `load()` и явный eager loading.
- Использовать pagination для больших выборок; cursor pagination применять
  только для heavy datasets, где она действительно необходима.
- Использовать `DB::transaction()` для атомарных multi-table операций.
- Не выполнять запросы в циклах, использовать explicit columns и соблюдать
  foreign keys, unique constraints и необходимые composite indexes.
- Не использовать `withTrashed()` без явной бизнес-необходимости.
- Не дублировать `deleted_at IS NULL`: Laravel Auth/Eloquent уже учитывают
  soft deletes.
- Миграции должны быть production-safe, backward-compatible по возможности,
  reversible и развертываемые без downtime, когда это возможно.

### API design

- Следовать REST и использовать API Resources, корректные HTTP status codes,
  pagination metadata и стабильную error structure.
- Не смешивать domain logic с presentation logic.
- API contract должен быть version-aware и совместим с frontend.
- Не менять response shape без миграционного пути и обновления клиентов.
- Для ошибок использовать стабильные machine-readable коды и безопасные
  сообщения. Не раскрывать stack traces, SQL, secrets или внутренние детали.

### Laravel security

- Использовать Sanctum cookie-based SPA auth, HttpOnly/Secure cookies и
  подходящую SameSite policy.
- Не хранить access tokens или sensitive data в LocalStorage.
- Всегда применять authorization, validation, mass assignment protection,
  CSRF и rate limiting.
- Login errors должны быть generic, например `auth.failed`.
- Не доверять клиентским данным; validate и authorize на сервере.
- Не логировать passwords, tokens, cookies и другие sensitive values.
- Signed URLs и secrets должны быть environment-driven.

### Laravel reliability and performance

- Redis использовать для cache, sessions, queues и throttling.
- Кэшировать только действительно expensive операции и учитывать invalidation.
- Не оптимизировать преждевременно; измерять bottleneck до изменения.
- Использовать queues для длительных и retriable операций.
- Для background jobs предусматривать idempotency, retries, timeout и
  failure handling.
- Использовать chunking для больших наборов данных и не хранить лишние
  collections в memory.

## Next.js architecture

### Framework-first и rendering

- По умолчанию использовать Server Components.
- `use client` применять только для browser APIs, interactivity, hooks и
  local state.
- Предпочитать server-side fetching, Next.js `fetch`, Route Handlers и Server
  Actions. Не превращать App Router в SPA.
- Использовать streaming, Suspense и loading/error boundaries там, где они
  улучшают UX.
- Минимизировать client bundle и не переносить legacy SPA-паттерны без
  необходимости.

### Structure

- Использовать Feature-Sliced Design как guideline, а не обязательную
  религию. Базовые слои: `app`, `pages`, `widgets`, `features`, `entities`,
  `shared`; `processes` добавлять только при реальной необходимости.
- Не создавать слой, feature или entity заранее. Для small/mid-size функций
  допустима более простая структура.
- Избегать excessive nesting, meaningless wrappers и deeply nested folders.
- Компоненты должны быть small, focused, composable и predictable.
- UI не должен содержать heavy business logic; разделять UI, async logic и
  domain behavior.

### Data fetching and state

- TanStack Query использовать для server state, caching, synchronization,
  mutations, invalidation и optimistic updates.
- Zustand использовать только для shared client state: UI state, modals,
  filters и temporary state.
- Не использовать Zustand как replacement для server cache и не создавать
  god store.
- Local state должен оставаться local. Не дублировать одно состояние между
  props, query cache, Zustand и local state.
- API layer должен быть thin, typed и feature-oriented: small composable
  functions или queries/mutations без giant service classes и unnecessary
  repositories/adapters.

### TypeScript, forms and validation

- Всегда использовать strict TypeScript и Zod для runtime validation.
- Не использовать `any`; предпочтительны inferred types, utility types,
  readonly и discriminated unions.
- DTO/schema должны быть source of truth для API contracts.
- React Hook Form использовать для forms; validation schema должна быть
  reusable и shared с API contract там, где это возможно.
- Не дублировать validation logic и не создавать uncontrolled form chaos.

### Performance and UI

- Оптимизировать только доказанные bottlenecks.
- Использовать lazy loading, dynamic imports, streaming и Suspense, когда
  они дают реальную пользу.
- Не злоупотреблять `useMemo`, `useCallback`, global state и deep prop
  drilling.
- Всегда учитывать loading, empty, error и unauthorized states.
- Использовать error boundaries и graceful fallbacks.

### Next.js security

- Никогда не доверять данным клиента.
- `NEXT_PUBLIC_*` использовать только для public values.
- Server secrets никогда не должны попадать в client bundle.
- Authentication и authorization проверять на сервере.
- Не хранить sensitive data в client state или browser storage.
- API requests должны использовать secure cookies и корректную CORS/CSRF
  policy совместно с Laravel.

## End-to-end integration

- Backend и frontend используют один typed API contract с stable response и
  error shapes.
- API versioning и breaking changes должны быть явно согласованы.
- Validation behavior должен быть согласованным; backend остается
  authoritative source и не доверяет frontend-only validation.
- Authentication flow должен быть единым: Sanctum cookies, secure
  configuration и server-side authorization.
- Не создавать duplicate auth logic в frontend.
- Для внешних integrations предусматривать timeout, retry, idempotency,
  graceful degradation и observable failures.
- Не использовать shared runtime state или local persistent storage в
  horizontally scaled deployment.
- Deployment должен быть Docker/Linux-ready и environment-driven.
- Secrets не хардкодятся и не коммитятся в repository.
- Логи должны быть structured, actionable и не содержать sensitive data.
- Для production предусматривать monitoring, traceable failures и
  incident-friendly diagnostics.

## Data lifecycle and migrations

- Продумывать cache invalidation, archival, soft deletion, cleanup, queue
  retries и idempotency до реализации.
- Не использовать destructive schema changes без migration strategy.
- Сохранять backward compatibility между backend, frontend и deployed
  workers.
- Для long-running migrations предусматривать batching и безопасный rollout.

## Testing and quality

- Покрывать tests behavior, а не implementation details.
- Backend: feature tests для API contracts, authorization, validation,
  security-sensitive flows и database transactions; unit tests для isolated
  domain logic.
- Frontend: component, integration и E2E tests для critical user flows,
  validation и error states.
- Не тестировать framework behavior или тривиальные accessors.
- Перед completion выполнять минимально необходимые проверки:

```bash
composer verify
npm run build
```

- Для frontend дополнительно запускать configured lint/typecheck команды.
- Не оставлять failing checks, placeholders, pseudo-code или TODO вместо
  реализации.

## Code style and maintainability

- Production-ready code only: complete, typed, tested и готовый к review.
- Использовать clear naming, small focused modules и self-documenting code.
- Комментарии объясняют WHY, а не WHAT. Не комментировать очевидное.
- Избегать magic, hidden side effects, unnecessary traits, giant hooks,
  god components/classes и artificial abstraction.
- Следовать Laravel Pint и configured frontend formatter/linter.
- Код должен быть удобен для onboarding, parallel development и incremental
  refactoring.
- При архитектурном выборе объяснять tradeoffs и long-term maintenance cost.

## Правила генерации решений

- Сначала определить реальную задачу, constraints и существующие
  framework-native mechanisms.
- Предлагать минимальное production-ready решение, затем добавлять
  complexity только при доказанной необходимости.
- Не вводить новые технологии без реальной пользы.
- Все примеры должны быть fully typed, runnable и учитывать security,
  error handling и tests.
- Не дублировать framework-specific правила в общих слоях.
- Не использовать placeholders, псевдокод или незавершенные реализации.
- Если официальный Laravel/Next.js way существует, использовать его.
