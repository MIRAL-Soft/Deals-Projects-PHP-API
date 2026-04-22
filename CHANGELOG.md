# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.1] — 2026-04-22

Security hardening pass following a full review (code, TLS, credentials, type safety, best practices). No public API changes; every fix is either a defensive narrowing or a log-hygiene improvement. Unit, integration (live) and PHPStan level 8 all remain green.

### Security

- **Exception chain no longer forwards Guzzle failures as `previous`** in `HttpClient::executeSafely()`. Guzzle's native exception toString can embed the full request URI and, depending on middleware, the `Authorization` header — those would then be picked up by downstream loggers that walk the exception chain (Monolog's IntrospectionProcessor, Sentry). Error-class name and Guzzle code are preserved for diagnostics.
- **Multipart upload file handle is now released in a `finally` block** (`HttpClient::postMultipart()`). On transport / 4xx / 5xx errors the stream would previously leak until the PHP request ended.
- **Path-segment validation** added (`AbstractResource::pathSegment()`): any ID concatenated into a URL is rejected if it contains `/`, `\\` or equals `..`, and is percent-encoded otherwise. All `find()` / `update()` calls route through it, eliminating path-traversal via server-supplied (or caller-forwarded) identifiers.
- **Response parser guards the "bare-scalar is an ID" path** with a regex (`^[A-Za-z0-9_\-]{1,64}$`). A proxy serving an HTML 200 maintenance page can no longer be silently accepted as a newly-created record ID — the library throws instead.
- **`Retry-After` now accepts HTTP-date form** per RFC 7231 §7.1.3 in addition to delta-seconds. Malformed headers fall back to exponential backoff rather than being swallowed.
- **Error messages strip C0/C1 control characters (including CR/LF)** before becoming part of exceptions. Prevents log-line forging via server-controlled response bodies.
- **`IdNormalizer::isValid()` regex is anchored** — values like `"'; DROP TABLE; --1"` that happen to contain a digit no longer pass validation.
- **`MixedResource::create()` and `HistoryResource::create()` throw when the server returns 2xx without a recognisable identifier**, instead of returning `''` which would have become an empty URL segment in subsequent calls.

### Bug fixes

- **`AbstractResource::paginateAll()` terminates on an empty page, not on `count < pageSize`.** The previous condition under-fetched whenever the server enforced a lower `Take` cap than requested. Offset now advances by the actual number of items returned.
- `QueryBuilder::take()` enforces the 100-item server cap client-side so callers get an immediate error instead of a silent server truncation.
- `ProjectDTO.state` and `DealDTO.state` are typed as `?string` rather than their matching enums — the live API serialises these values localised to the installation's language (a German install returns `"Umsetzung"` where the docs list `"Implementation"`). The enum classes remain available as reference helpers.

### Type-safety / best practices

- PHPStan clean at level 8 across `src/`.
- New defensively-typed hydration helpers on `AbstractDTO`: `stringKeyedMap()`, `stringKeyedStringMap()`, `listOrEmpty()` — DTOs now produce the exact array shape advertised on their properties rather than leaking the loose `array<int|string, mixed>` type from the HTTP layer.
- Added inline `@var array<string, mixed>` narrowings at the HTTP → DTO boundary in `AbstractResource` and `DocumentResource`.
- `QueryBuilder` carries a `@phpstan-consistent-constructor` annotation; the one remaining suppressed warning on `new static()` is documented at the call site.
- Explicit `(int)` cast in `RateLimiter::resolveDelayMs()` guards against `2 ** $attempt` inference drift.

### Tests

- Added 9 security-focused unit tests covering: path-traversal rejection, URL encoding of ID segments, HTML-error-page rejection in `ResponseParser`, control-character stripping in exception messages, `Retry-After` HTTP-date handling, malformed `Retry-After` fallback, `MAX_TAKE` client-side enforcement, garbage-input rejection in `IdNormalizer::isValid()`, and `MixedResource` throw-on-missing-id.
- Unit suite: 114 tests, 238 assertions.
- Integration suite (live): 9 tests, 11 assertions.

## [0.1.0] — 2026-04-22

Initial public preview on the `APIv1` branch. The library covers every
Deals & Projects REST endpoint that is documented in the official knowledge
base with a concrete, verified example. Overview-only mentions without a
worked example are intentionally not exposed — see `README.md` for the scope
rationale.

### Added

**Scaffolding & tooling**

- `composer.json` targeting PHP ≥ 8.3 with Guzzle 7 and PSR-3 Log; dev-only PHPUnit 10 and PHPStan.
- `phpunit.xml` with separate `Unit` (default) and `Integration` (opt-in) test suites.
- `.gitignore`, `tests/bootstrap.php`, and `tests/.env.test.example` template — integration tests skip gracefully when credentials are absent.
- Comprehensive `README.md` covering every resource, field, query filter, pagination, error handling, and testing workflow.
- `bin/ApiCompatChecker.php` + `config/api-spec-snapshot.json` — CI-friendly check that guards the documented public surface against accidental drift.

**Infrastructure**

- `DealsAndProjectsConfig` — immutable configuration with `fromEnv()` / `fromArray()` factories, `#[\SensitiveParameter]` on the API key, TLS-only base URL validation, redacted `__debugInfo()`.
- Exception hierarchy rooted at `DealsAndProjectsApiException`: `AuthenticationException` (401/403), `NotFoundException` (404), `ValidationException` (400/422), `RateLimitException` (429), `ServerException` (5xx).
- `HttpClient` — Guzzle-based transport with HTTP Basic auth, strict TLS and https-only redirects, per-request `http_errors: false`, multipart-upload support for `/api/document`.
- `RateLimiter` — exponential back-off with jitter for 429 / 5xx on idempotent verbs only; POST is never retried automatically to prevent duplicate records.
- `ResponseParser` — handles bare JSON arrays, objects, and scalar-ID bodies (`"C28401433"` from `/api/mixed`) uniformly.
- `DateFormatter` — round-trips the Deals & Projects wire format `yyyy-MM-ddTHH:mm:ss`.
- `IdNormalizer` — reconciles int / numeric-string / letter-prefixed IDs (`C…`, `P…`, `Document_…`).

**Base contracts**

- `AbstractDTO` with defensive type-coercion helpers (`idOrNull`, `intOrNull`, `stringOrNull`, `floatOrNull`, `boolOrNull`, `dateOrNull`, `arrayOrNull`, `stringListOrNull`) and outbound `filterOutgoing()` helper that strips nulls and serialises dates / nested DTOs.
- `AbstractResource` with protected helpers for fetch / list / paginated cursor / POST / PUT — each concrete resource exposes only the methods its endpoint actually supports.
- `QueryBuilder` base with `skip` / `take` pagination; subclasses declare typed filter setters for their endpoint.
- Enums: `Gender`, `ProjectState`, `DealState`, `OrderType`, `CommunicationType`. Note: `ProjectDTO.state` and `DealDTO.state` are typed as `?string`, not as the matching enum — the live API serialises state values localised to the installation's language (a German install returns `"Umsetzung"` where the docs list `"Implementation"`), so an enum-typed property would silently drop valid data. The enum classes remain available as a reference for callers who want to compare against canonical English values via `ProjectState::tryFrom($dto->state)`.

**Resources**

- `ContactResource` (list, find, update via `/api/contact[/{id}]`). Creation is delegated to `MixedResource`.
- `ContactPersonResource` (list, create via `/api/contactperson`).
- `MixedResource` (atomic contact + contact person creation via `/api/mixed`).
- `ProjectResource` (list, find, create via `/api/project[/{id}]`).
- `DealResource` (list, find, create via `/api/deal[/{id}]`).
- `OrderResource` (list, find, create via `/api/order[/{id}]`; covers offers, invoices, credit notes, etc.).
- `DocumentResource` (list, find, multipart upload via `/api/document[/{id}]`).
- `TaskResource` (list, create via `/api/task`).
- `UserResource` (read-only list via `/api/user`).
- `HistoryResource` (write-only create via `/api/history`).
- `CustomTableEntryResource` (list, create via `/api/customtableentry`; `TableName` required).
- `CtiResource` (newCall / callAnswered / callHangup via `/v1/CTI/*`).

**Typed DTOs**

- `ContactDTO`, `ContactPersonDTO`, `ProjectDTO`, `DealDTO`, `OrderDTO`, `OrderItemDTO`, `DocumentDTO`, `TaskDTO`, `UserDTO`, `HistoryEntryDTO`, `CustomTableEntryDTO`, plus embedded `AddressDTO` and `CommunicationDTO`.

**Query builders**

- `ContactQuery`, `ContactPersonQuery`, `ProjectQuery`, `DealQuery`, `OrderQuery`, `DocumentQuery`, `TaskQuery`, `CustomTableEntryQuery`.

**Client facade**

- `DealsAndProjectsClient` with lazy accessors for every resource; keeps a cached instance per resource for the lifetime of the client.

**Tests**

- 105 unit tests covering configuration validation, HTTP behaviour, retry semantics, response parsing, DTO hydration, query-builder encoding, resource method dispatch, and the client facade.
- 9 opt-in read-only integration tests (one per resource) that skip cleanly when credentials are absent.

### Excluded (intentionally)

- `DELETE` on any resource — not documented by Deals & Projects.
- `POST /api/contact` — not documented (use `MixedResource::create()`).
- `PUT` on any resource other than `/api/contact/{id}` — the overview table hints at it for several resources but no concrete example is published, so the library does not expose the call.
- Delta-sync helpers — the API does not offer a modified-since filter.

[0.1.1]: https://github.com/MIRAL-Soft/Deals-Projects-PHP-API/tree/APIv1
[0.1.0]: https://github.com/MIRAL-Soft/Deals-Projects-PHP-API/tree/APIv1

[Unreleased]: https://github.com/MIRAL-Soft/Deals-Projects-PHP-API/tree/APIv1
