## Project

**Scrada PHP SDK** (`masmerise/scrada-php-sdk`)

An unofficial PHP SDK for Scrada's API, a Belgian digital bookkeeping platform for POS software ("kassasystemen"). It covers the Company, CashBook and POS resources on top of Saloon PHP, with strong typing through value objects and a resource/request/failure pattern.

### Constraints

- **Tech stack**: PHP ~8.6, Saloon PHP v4. Follow the existing patterns.
- **Convention**: New code must match the SDK conventions (value objects, mapping traits, resource classes, typed failures).
- **API spec**: The Scrada docs (https://scrada.be/api-documentation/) are JS-rendered, so endpoint details may need to be supplied manually.

## Commands

| Command | What it does |
|---------|--------------|
| `composer test` | PHPUnit integration tests against the real Scrada **test** environment |
| `composer stan` | PHPStan (level 5, `src/` only) |
| `composer format` | Laravel Pint |
| `composer verify` | `stan` + `test` |

Tests need `tests/.env` (copy `tests/.env.example`): `API_KEY`, `PASSWORD`, `CASH_BOOK_ID`, `COMPANY_ID`.
CI (`.github/workflows`) runs tests and PHPStan on PHP 8.6.

## Technology Stack

### Runtime dependencies
| Package | Installed | Purpose |
|---------|-----------|---------|
| PHP | 8.6 (`~8.6`) | Runtime. 8.6 features are allowed, e.g. partial function application (`ReceiptId::fromString(?)`) and `array_first()` |
| saloonphp/saloon | 4.5.2 (`^4.0`) | Connector, requests, `HasJsonBody` |
| saloonphp/rate-limit-plugin | 2.5.3 (`^2.0`) | Rate limiting on the connector (`RateLimiting/TokenBucketAlgo`) |
| psr/simple-cache | 3.0.0 (`^3.0`) | PSR-16 store for rate limits (`Scrada::withStore()`) |
| webmozart/assert | 2.5.1 (`^2.0`) | Validation inside value objects and DTO factories |

### Dev dependencies
| Package | Installed | Notes |
|---------|-----------|-------|
| phpunit/phpunit | 13.4.8 | Attribute-based (`#[Test]`, `#[Group]`); no docblock annotations |
| phpstan/phpstan | 2.3.7 | Config in `phpstan.neon.dist` |
| laravel/pint | 1.32.3 | Config in `pint.json` |
| vlucas/phpdotenv | 5.8.1 | Loads `tests/.env` |

## Patterns to Follow

All files start with `<?php declare(strict_types=1);`. Use the POS "Add receipts" feature as the reference implementation.

### 1. Directory layout
```
src/<Resource>/
  <Resource>Resource.php            # public methods, `/** @internal */ final readonly`, extends Core\Http\ScradaResource
  <Action>/<Action>.php             # parameter DTO (e.g. Pos/AddReceipts/AddReceipts.php)
  <Action>/<SubDto>.php             # nested DTOs (Receipt, ReceiptLine, Customer, ...)
  <Action>/Request/<Action>Request.php
  <Action>/Failure/CouldNot<Action>.php
  Type/<Plural>.php                 # collections
  Type/Primitive/*.php              # value objects and backed enums
  Type/Mapping/Maps<Things>.php     # response -> type mapping traits
```
Shared code is in `src/Core` (`Collection`, `Date`, `DateTimeWithOffset`, failures, connector, `transform()` helper).

### 2. Request
`final class XRequest extends Request implements HasBody`, `use HasJsonBody`, `protected Method $method`, constructor with `private readonly` typed IDs plus the DTO, `defaultBody()` returning `$this->data->toArray()`, and `resolveEndpoint()` built from `->toString()` IDs (e.g. `"company/{$companyId}/pos/receipts"`). Mark it `/** @internal */`.

### 3. Parameter DTO
`final readonly class` with a private constructor and a `public static function parameters(...)` factory (named args, optional params default to `null`, `Assert::` checks in the factory). `toArray()` maps to the API's exact camelCase keys and unwraps value objects (`->toString()`, `->toFloat()`, `->value`). Optional fields are dropped with `array_filter([...], static fn (mixed $v): bool => $v !== null)`.

### 4. Value objects and enums
Primitives are `final readonly` classes with a private constructor and named factories (`fromString`, `fromFloat`, `fromInt`, `zero`) that validate with `Assert`. They implement `JsonSerializable` and `Stringable`. API code lists are backed enums (`VatType: int`, `UnitType`, `CountryCode`, ...).

### 5. Collections
`/** @extends Collection<Item> */ final readonly class Items extends Collection {}`, built with `::including(...)`, `::of([...])` or `::empty()`.

### 6. Failure
`final class CouldNot<Action> extends ValidationException {}`. `ScradaResource::send()` throws it for non-2xx responses, `CouldNotAuthenticate` on 401, and `UnknownException` for transport/JSON errors.

### 7. Resource method
A docblock with a summary, `@param`, `@return` and all four `@throws` (the action failure, `CouldNotAuthenticate`, `UnknownException`, `ValidationException`). The method calls `$this->send(request: ..., onFailure: CouldNotX::class)` and maps the result into typed objects. A new resource also has to be registered as a public property in `src/Scrada.php`.

### 8. Tests
Integration tests only. Write a `trait <Resource>Tests` in `tests/<Resource>/` with `/** @mixin ScradaTest */`, `#[Group('<resource>')]` and `#[Test]` snake_case methods, using Arrange/Act/Assert comments and `$this->scrada->...`. Then add the trait to `tests/ScradaTest.php`.

## What NOT to Use

| Avoid | Use instead |
|-------|-------------|
| Guzzle / Symfony HttpClient directly | Saloon `Request` + `HasJsonBody` through the connector (keeps auth, retry, rate limits) |
| `illuminate/collections` | `Scrada\Core\Type\Collection` |
| spatie/data or other DTO libraries | Plain readonly classes with `parameters()` + `toArray()` |
| PHP-CS-Fixer directly | `composer format` (Pint) |
| Saloon `MockClient` or other HTTP fakes in tests | Real test API + dotenv credentials |
