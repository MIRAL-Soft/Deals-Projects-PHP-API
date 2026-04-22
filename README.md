# Deals & Projects PHP API Client

A professional PHP client library for the [Deals & Projects](https://www.dealsandprojects.com/) REST API.

Modelled after [miralsoft/docbee-php-api](https://github.com/MIRAL-Soft/docbee-php-api), the library offers strict types, readonly configuration, typed DTOs, capability-scoped resource classes, typed exceptions per HTTP status, and retry-aware HTTP handling.

> **Status:** work in progress on branch `APIv1`. The library implements only what is explicitly documented in the official Deals & Projects knowledge base. See [Scope and limitations](#scope-and-limitations) below.

---

## Table of contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Authentication](#authentication)
- [Configuration](#configuration)
- [Quick start](#quick-start)
- [Resources](#resources)
  - [Contact](#contact)
  - [ContactPerson](#contactperson)
  - [Mixed (atomic contact + contact person)](#mixed-atomic-contact--contact-person)
  - [Project](#project)
  - [Deal](#deal)
  - [Order](#order)
  - [Document](#document)
  - [Task](#task)
  - [User](#user)
  - [History](#history)
  - [CustomTableEntry](#customtableentry)
  - [CTI](#cti)
- [Pagination](#pagination)
- [Filtering and queries](#filtering-and-queries)
- [Custom fields](#custom-fields)
- [Dates and time zones](#dates-and-time-zones)
- [Error handling](#error-handling)
- [Rate limiting and retries](#rate-limiting-and-retries)
- [Logging](#logging)
- [Testing](#testing)
- [Scope and limitations](#scope-and-limitations)
- [Security](#security)
- [License](#license)

---

## Requirements

- PHP ≥ 8.3
- ext-json, ext-curl
- Composer
- A Deals & Projects administrator account with API access enabled

---

## Installation

```bash
composer require miralsoft/dealsandprojects-api
```

---

## Authentication

The Deals & Projects API uses **HTTP Basic authentication** with an administrator email address and a personal API key. All requests must go over HTTPS — the client enforces this and refuses plain-HTTP redirects.

1. Log in to Deals & Projects as an administrator.
2. While logged in, open <https://api.dealsandprojects.com/Login/GetApiKey> in the same browser session. The page returns your personal API key as plain text.
3. Pass the email and key to `DealsAndProjectsConfig` (see below).

API access can be toggled per user in the Deals & Projects UI. It is enabled by default for main users.

> The API key is personal and tied to the user's permissions. Treat it like a password: keep it out of source control, rotate it if leaked, and never log it.

---

## Configuration

```php
use miralsoft\dealsandprojects\api\Client\DealsAndProjectsClient;
use miralsoft\dealsandprojects\api\Config\DealsAndProjectsConfig;

$config = new DealsAndProjectsConfig(
    email:  'admin@example.com',
    apiKey: getenv('DAP_API_KEY'),              // keep this out of code
    baseUrl: 'https://api.dealsandprojects.com', // optional, this is the default
    timeout: 30,                                 // request timeout in seconds
    connectTimeout: 10,                          // connect timeout in seconds
);

$client = new DealsAndProjectsClient($config);
```

The configuration object is immutable (`readonly`). The API key parameter is annotated with `#[\SensitiveParameter]` so it is redacted from stack traces, and `__debugInfo()` masks the stored value.

---

## Quick start

```php
use miralsoft\dealsandprojects\api\Query\ContactQuery;

// List the first 50 contacts with category "Kunde" located in Fürth.
$query = ContactQuery::new()
    ->mainCategory('Kunde')
    ->city('Fürth')
    ->take(50);

foreach ($client->contacts()->list($query) as $contact) {
    echo $contact->id . ' → ' . $contact->organization . PHP_EOL;
}

// Fetch a single project by ID.
$project = $client->projects()->find(1234);

// Create a new project.
$newProject = $client->projects()->create([
    'Name'              => 'Website relaunch',
    'Category'          => 'Consulting',
    'State'             => 'Setup',
    'ProjectManagerId'  => 27625779,
    'StartDate'         => '2026-05-01T00:00:00',
]);

// Auto-paginate across all tasks of a project.
foreach ($client->tasks()->cursor($client->tasks()->query()->projectId(1234)) as $task) {
    processTask($task);
}
```

---

## Resources

Each resource exposes only the methods that the official Deals & Projects documentation demonstrates with a concrete, verified example. Methods that the overview table hints at but that are not shown to work have intentionally been left out. See [Scope and limitations](#scope-and-limitations).

### Contact

Represents a contact record — either a company or a private person.

| Method | HTTP | Path | Doc |
|---|---|---|---|
| `list(ContactQuery $q = null)` | GET | `/api/contact` | [link](https://help.dealsandprojects.com/support/solutions/articles/77000433185-kontakte-auflisten-rest-api-) |
| `find(int\|string $id)` | GET | `/api/contact/{id}` | [link](https://help.dealsandprojects.com/support/solutions/articles/77000433174-zugriff-auf-das-api) |
| `update(int\|string $id, array $data)` | PUT | `/api/contact/{id}` | [link](https://help.dealsandprojects.com/support/solutions/articles/77000433178-rest-api-beispiel-php-aufruf) |

Creation is performed through [Mixed](#mixed-atomic-contact--contact-person) (`POST /api/mixed`); a standalone `POST /api/contact` is not documented.

**Filter parameters** (`ContactQuery`)

| Name | Type | Description |
|---|---|---|
| `mainCategory` | string | Name of a top-level category |
| `tag` | string | Merkmal / cloud tag |
| `fulltext` | string | Name search (organisation / first / last name) |
| `city` | string | Comma-separated city names |
| `zipCodes` | string | Comma-separated ZIP codes (partial allowed) |
| `country` | string | Comma-separated country names |
| `hasEmailAddress` | bool | `true` = only with email, `false` = only without |
| `isActive` | bool | Default returns only active contacts |
| `skip` / `take` | int / int | Pagination (see [Pagination](#pagination)) |

### ContactPerson

Represents a person attached to a parent contact.

| Method | HTTP | Path |
|---|---|---|
| `list(ContactPersonQuery $q = null)` | GET | `/api/contactperson` |
| `create(array $data)` | POST | `/api/contactperson` |

**Required fields on create:** `ContactId`, `LastName`.
**Optional:** `FirstName`, `Gender` (`Organization`/`Male`/`Female`), `Title`, `Department`, `Position`, `Birthday`, `Salutation`, `TextSalutation`, `Tags` (array of existing tag names), `CustomField`, `Communication` (object keyed by `CommunicationType`).

### Mixed (atomic contact + contact person)

Write-only endpoint for creating a contact and its first contact person atomically.

| Method | HTTP | Path |
|---|---|---|
| `create(array $data)` | POST | `/api/mixed` |

If the payload includes both `Organization` and `LastName`, a contact **and** a contact person are created. If only one is set, only that record is created. The response contains the ID of the created record prefixed with `C` for contact and `P` for contact person (for example `C28401433`, `P28401434`).

### Project

| Method | HTTP | Path |
|---|---|---|
| `list(ProjectQuery $q = null)` | GET | `/api/project` |
| `find(int $id)` | GET | `/api/project/{id}` |
| `create(array $data)` | POST | `/api/project` |

**Create fields**

| Name | Type | Required | Notes |
|---|---|---|---|
| `Name` | string | yes | Max. 70 characters |
| `LongDescription` | string | no | Multi-line |
| `Category` | string | no | Category name from config |
| `State` | string | no | `Setup`, `Implementation`, `Delivery`, `Billing`, `Support`, `Archived` |
| `CustomerName` / `CustomerId` | string / int | no | Email or user ID |
| `ProjectManagerName` / `ProjectManagerId` | string / int | no | Email or user ID |
| `StartDate` / `EndDate` | date | no | Format `yyyy-MM-ddTHH:mm:ss` |
| `CustomField` | object | no | See [Custom fields](#custom-fields) |

**Filter parameters** (`ProjectQuery`)

`evenStoredProjects` (bool, `true` returns only archived, `false` excludes them, `null` returns all) · `userId` · `projectState` · `category` · `startDate` · `endDate` · `skip` / `take`.

### Deal

| Method | HTTP | Path |
|---|---|---|
| `list(DealQuery $q = null)` | GET | `/api/deal` |
| `find(int $id)` | GET | `/api/deal/{id}` |
| `create(array $data)` | POST | `/api/deal` |

**Create fields**

| Name | Type | Required | Notes |
|---|---|---|---|
| `Name` | string | yes | Max. 70 characters |
| `LongDescription` | string | no | Multi-line |
| `Category` | string | no | |
| `Stage` | string | no | Configurable label (e.g. "Angebot", "Gespräch", "Abschluss") |
| `State` | string | no | `Open`, `Pause`, `Won`, `Lost` |
| `CustomerId` / `CustomerName` | int / string | no | ID or email |
| `DealOwnerId` / `DealOwnerName` | int / string | no | ID or email |
| `Probability` | float | no | Win probability (star rating) |
| `ExpectedDate` | date | no | |
| `ExpectedValue` | float | no | Currency amount |
| `CustomField` | object | no | |

**Filter parameters** (`DealQuery`)

`dealState` · `userId` · `dealStage` · `category` · `expectedDateFrom` · `expectedDateTo` · `dealWonDateFrom` · `dealWonDateTo` · `skip` / `take`.

### Order

Covers offers, order confirmations, invoices, credit notes, delivery notes, bookings, incoming invoices and opportunities. The type is selected via `OrderType`.

| Method | HTTP | Path |
|---|---|---|
| `list(OrderQuery $q = null)` | GET | `/api/order` |
| `find(int $id)` | GET | `/api/order/{id}` |
| `create(array $data)` | POST | `/api/order` |

**Create fields**

| Name | Type | Required | Notes |
|---|---|---|---|
| `Subject` | string | yes | Short designation |
| `OrderType` | string | yes | `Offer`, `Confirmation`, `Invoice`, `DeliveryNote`, `CreditNote`, `Booking`, `IncomingInvoice`, `Opportunity` |
| `Contact` / `ContactId` / `Person` / `PersonId` | string / int | yes (one of) | Email or ID |
| `Items` | array of objects | yes | See below |
| `IntroductoryText` / `ConclusionText` | string | no | |
| `Date` | datetime | no | Defaults to now |
| `OrderState` | string | no | Depends on `OrderType` |
| `TimeOfSupply` / `TimeOfSupplyEnd` | date | no | Service period |
| `EstimatedConfirmation` | date | no | |
| `ConfirmationProbability` | float | no | Percent |
| `ReferenceNumber` | string | no | Purchase-order number |
| `Agent` / `AgentId` | string / int | no | Owner |
| `PaymentTerms`, `DeliveryTerms`, `DeliveryDate` | string | no | |
| `CustomField` | object | no | |

**Item fields**

`Quantity` (float), `ProductNumber`, `NetSalePrice`, `NetPurchasePrice` (WebAccess only), `Designation`, `LongDescription`, `ProductGroup` (must exist), `TaxRate` (percent), `Unit`.

**Filter parameters** (`OrderQuery`)

`contactId` · `personId` · `projectId` · `userId` · `orderType` · `orderState` (ignored unless `orderType` is set) · `fromDate` · `toDate` · `isDraft` · `skip` / `take`.

### Document

| Method | HTTP | Path |
|---|---|---|
| `list(DocumentQuery $q = null)` | GET | `/api/document` |
| `find(int $id)` | GET | `/api/document/{id}` |
| `upload(array $metadata, string $filePath)` | POST | `/api/document` (multipart) |

**Upload metadata fields**

| Name | Type | Notes |
|---|---|---|
| `Title` | string | Document name |
| `DateTime` | datetime | |
| `UserId` / `User` | int / string | Defaults to the authenticated user |
| `ContactId` / `Contact` / `PersonId` / `Person` | int / string | Accepts ID or email |
| `ProjectId` | int | |
| `IsOutbound` | bool | |
| `WithHistory` | bool | Creates a history entry when `true` |

**Filter parameters** (`DocumentQuery`)

`contactId` · `personId` · `projectId` · `orderBy` (`Name` ascending, `Date` descending — default `Date`) · `skip` / `take`.

> At least one of `contact`, `person`, `project` must be supplied on upload, along with the file itself.

### Task

| Method | HTTP | Path |
|---|---|---|
| `list(TaskQuery $q = null)` | GET | `/api/task` |
| `create(array $data)` | POST | `/api/task` |

**Create fields**

`Subject` (max. 250 chars), `Description` (multi-line, HTML allowed), `State` (status label), `User` / `UserId`, `ContactId`, `ProjectId`, `StartDate`, `EndDate`, `Deadline`, `IsBillable` (bool), `CustomField`.

**Filter parameters** (`TaskQuery`)

`userName` (name or email) · `contactId` · `projectId` · `fulltext` · `isClosed` (`true` = only closed, `false` = only open) · `state` · `skip` / `take`.

### User

Read-only directory of Deals & Projects users.

| Method | HTTP | Path |
|---|---|---|
| `list()` | GET | `/api/user` |

**Response fields:** `Id` (int), `FirstName`, `LastName`, `EmailAddress`, `Gender`, `IsAdministrator` (bool), `IsActive` (bool).

### History

Write-only. Creates a history entry associated with a contact, person, and/or project.

| Method | HTTP | Path |
|---|---|---|
| `create(array $data)` | POST | `/api/history` |

**Required:** `Content` (must be HTML).
**Recommended:** `IsHTML: true` (required when supplying `DocumentIds`).
**Optional:** `DateTime` (UTC, defaults to now), `IsOutgoing` (bool), `Project` / `ProjectId`, `Contact` / `ContactId`, `User` / `UserId` (defaults to the API-key owner), `DocumentIds` (comma-separated list such as `"Document_33834,Document_33770"`).

### CustomTableEntry

Access rows of a user-defined custom table.

| Method | HTTP | Path |
|---|---|---|
| `list(CustomTableEntryQuery $q)` | GET | `/api/customtableentry` |
| `create(array $data)` | POST | `/api/customtableentry` |

**Required on list and create:** `TableName` (the table's internal name).
**Create fields:** `TableName`, `CustomField` (object, keys are prefixed with the table's internal name), `OwnerId` or `OwnerName` (contact or project), `Subject` (display label; derived from custom fields when omitted).

### CTI

Telephony integration. CTI endpoints live under `/v1/CTI/...` rather than `/api/...`.

| Method | HTTP | Path |
|---|---|---|
| `newCall(array $payload)` | POST | `/v1/CTI/NewCall` |
| `callAnswered(array $payload)` | POST | `/v1/CTI/CallAnswered` |
| `callHangup(array $payload)` | POST | `/v1/CTI/CallHangup` |

**Payload fields:** `CallId` (GUID string), `Number` (E.164 recommended, e.g. `+491791141900`), optional `UserId`, `UserName`.

---

## Pagination

All list endpoints support the parameters `Skip` and `Take`:

- `Take` defaults to 50 and is capped at 100 by the server.
- `Skip` is zero-based.
- List responses are **plain JSON arrays** — there is no wrapper object and no `totalCount`.

The library offers three ways to consume a list endpoint:

```php
// Single page — fast, honours your Skip/Take.
$page = $client->contacts()->list($query);

// All pages loaded eagerly into memory.
$all = $client->contacts()->listAll($query);

// Lazy iterator — recommended for large result sets.
foreach ($client->contacts()->cursor($query) as $contact) {
    // ...
}
```

Because the API returns no total count, `cursor()` keeps fetching pages until the server returns fewer rows than `Take`, at which point it stops. A hard safety cap prevents runaway loops.

---

## Filtering and queries

Each resource that supports filtering ships a dedicated query builder that mirrors the documented parameters of its endpoint. Builders are immutable and chainable:

```php
use miralsoft\dealsandprojects\api\Query\DealQuery;

$query = DealQuery::new()
    ->dealState('Open')
    ->expectedDateFrom(new DateTimeImmutable('2026-01-01'))
    ->take(100);

$hotDeals = $client->deals()->list($query);
```

Builders only accept parameters the API documents for that endpoint — attempting to filter `/api/task` by `City`, for example, is a compile-time error rather than a silent server-side no-op.

---

## Custom fields

Custom fields are exchanged via a flat `CustomField` object (key → value):

```php
$client->projects()->create([
    'Name'        => 'Site redesign',
    'CustomField' => [
        'Bereiche'   => 'Marketing, Web',
        'Projekttyp' => 'Fixed price',
    ],
]);
```

For [custom table entries](#customtableentry), field keys are prefixed with the table's internal name (for example `Test_TabelleTest_Feld_in_Tabelle`). Consult your Deals & Projects configuration for the exact key names.

---

## Dates and time zones

Deals & Projects expects dates in ISO-8601-ish **`yyyy-MM-ddTHH:mm:ss`** format **without** time-zone offset. Pass either a `DateTimeInterface` (the client formats it for you) or a pre-formatted string.

History entries use UTC; other endpoints do not document the time zone — treat timestamps as server-local unless you have confirmed otherwise.

---

## Error handling

Every non-2xx response throws a typed exception derived from `DealsAndProjectsApiException`:

| HTTP status | Exception | When it is raised |
|---|---|---|
| 401, 403 | `AuthenticationException` | Missing / wrong credentials, or user lacks API permissions |
| 404 | `NotFoundException` | Record does not exist |
| 400, 422 | `ValidationException` | Malformed payload / failed validation |
| 429 | `RateLimitException` | Too many requests — see [Rate limiting and retries](#rate-limiting-and-retries) |
| 500–599 | `ServerException` | Server-side error |
| network / timeout | `DealsAndProjectsApiException` | Transport failure |

All exceptions expose `getStatusCode()`, `getRequestUrl()`, and `getResponseBody()` (with credentials redacted).

```php
use miralsoft\dealsandprojects\api\Exception\NotFoundException;

try {
    $project = $client->projects()->find(999_999_999);
} catch (NotFoundException) {
    $project = null;
}
```

> The Deals & Projects API does not document a stable error-response envelope. The library surfaces the raw response body verbatim (minus credentials) in `getResponseBody()` so you can inspect server hints without guessing at field names.

---

## Rate limiting and retries

The API does not publish its rate limits, but 429 responses are handled automatically. `HttpClient` retries idempotent failures (GET, PUT) up to three times with exponential back-off and jitter, and honours `Retry-After` when the server sends it. POST requests are **not** retried automatically, because retrying a POST can double-create records.

You can disable or tune retries on the config:

```php
$config = new DealsAndProjectsConfig(
    email: '...', apiKey: '...',
    maxRetries: 0, // disable retries altogether
);
```

---

## Logging

Inject any PSR-3 logger to trace request metadata (method, URL, status, duration). Request and response bodies are **not** logged by default to avoid leaking credentials or PII:

```php
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

$logger = new Logger('dap');
$logger->pushHandler(new StreamHandler('php://stderr'));

$client = new DealsAndProjectsClient($config, logger: $logger);
```

---

## Testing

### Unit tests

```bash
composer test
```

Unit tests run entirely against a mocked HTTP client; no credentials required.

### Integration tests (opt-in, read-only)

Integration tests hit the real Deals & Projects API and **only perform GET requests** — the library never sends writes against production.

1. Copy `tests/.env.test.example` to `tests/.env.test` and fill in your credentials:

   ```dotenv
   DAP_API_EMAIL=admin@example.com
   DAP_API_KEY=your-api-key
   DAP_API_BASE_URL=https://api.dealsandprojects.com
   ```

2. Run:

   ```bash
   composer test:integration
   ```

When `tests/.env.test` is missing or any required variable is empty, integration tests skip automatically via `markTestSkipped()` — they never fail the build for absent credentials.

### Static analysis

```bash
composer analyse
```

Runs PHPStan at level 8 across `src/`.

---

## Scope and limitations

The library follows the official [Deals & Projects help articles](https://help.dealsandprojects.com/support/solutions/folders/77000302113) strictly. **Methods are only implemented when the documentation provides a concrete, verified example.** Fields and endpoints mentioned in overview tables without a worked example have been left out to avoid exposing behaviour that may not work.

Concrete consequences:

- No `DELETE` operation on any resource (none are documented).
- `PUT` is exposed only for `/api/contact/{id}` (the only resource with a verified PUT example).
- `POST /api/contact` is not exposed — contact creation goes through [Mixed](#mixed-atomic-contact--contact-person).
- `User` and `History` are intentionally single-purpose: `User` is read-only; `History` is write-only.
- No delta-sync helpers (`findModifiedSince`, `findCreatedSince`) — the API does not offer a modified-since filter.
- CTI endpoints are versioned separately under `/v1/CTI/...` and live on a dedicated resource.
- Some field semantics are inconsistent in the official docs (notably `Deal.Stage` versus `Deal.State` and `Order.OrderState`). The library treats them as free strings so they reflect whatever your Deals & Projects installation accepts.

If you need an operation that this library does not expose, either:

1. Use the underlying `HttpClient` directly (`$client->http()`) to issue the request by hand, or
2. Open an issue on GitHub with a link to the official docs page demonstrating the call so we can add it safely.

---

## Security

- **TLS enforced.** Guzzle is configured with `verify: true`; redirects are allowed only to HTTPS URLs.
- **Credentials are never logged.** `DealsAndProjectsConfig` marks the API key with `#[\SensitiveParameter]` and masks it in `__debugInfo()`. Request/response bodies are excluded from the default logger.
- **Integration tests are read-only.** The test suite does not create, update, or delete any records.
- **Typed exceptions.** Errors carry the HTTP status and a redacted body so you can respond precisely without leaking secrets.
- **Input validation** happens client-side where the docs document a constraint (for example `Name` on project create is required and capped at 70 characters).

---

## License

See [`LICENSE`](LICENSE).
