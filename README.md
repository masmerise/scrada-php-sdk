<p align="center">
<img src="https://www.scrada.be/wp-content/uploads/2023/10/ScradaLogoWebsite.png" alt="Scrada PHP SDK" height="50">
<img src="https://www.php.net/images/logos/php-logo.svg" alt="PHP" height="40">
</p>

<p align="center">
<a href="https://github.com/masmerise/scrada-php-sdk/actions"><img src="https://github.com/masmerise/scrada-php-sdk/actions/workflows/test.yml/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/masmerise/scrada-php-sdk"><img src="https://img.shields.io/packagist/dt/masmerise/scrada-php-sdk" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/masmerise/scrada-php-sdk"><img src="https://img.shields.io/packagist/v/masmerise/scrada-php-sdk" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/masmerise/scrada-php-sdk"><img src="https://img.shields.io/packagist/l/masmerise/scrada-php-sdk" alt="License"></a>
</p>

## Scrada PHP SDK

This SDK provides convenient, fully-typed access to [Scrada's API](https://www.scrada.be/api-documentation/).

## Installation

You can install the package via [composer](https://getcomposer.org):

```bash
composer require masmerise/scrada-php-sdk
```

### Adapters

You may also use one of the available adapters instead:

- [Laravel](https://github.com/masmerise/scrada-for-laravel)

## Getting started

You can always refer to the [documentation](https://www.scrada.be/api-documentation/) to examine the various resources that are available.

### Setup

```php
use Scrada\Authentication\Credentials;
use Scrada\Scrada;

$credentials = Credentials::present(
    key: '4844a45c-33d1-4937-83f4-366d36449eaf', 
    password: 'SajA1NOEphxVMwTTFzrDswj3AQkEGCCJ',
); 

$scrada = Scrada::authenticate($credentials);
```

### Data retrieval

```php
use Scrada\CashBook\Type\Primitive\CashBookId;
use Scrada\Company\Type\Primitive\CompanyId;

$companyId = CompanyId::fromString('4ccc0005-0bdd-430b-8f45-264c3f1a2a02');
$company = $scrada->company->get($companyId);

$cashBooks = $scrada->cashBook->all($companyId);
$cashBook = $scrada->cashBook->get($companyId, CashBookId::fromString('d84835b0-7125-4f8f-b10a-957a0cc73089'));
```

### Resource update

```php
use Scrada\CashBook\Type\Primitive\CashBookId;
use Scrada\CashBook\Type\Primitive\CodaGenerationPeriod;
use Scrada\CashBook\Type\Primitive\Name;
use Scrada\CashBook\Update\UpdateCashBook;
use Scrada\Company\Type\Primitive\CompanyId;

$companyId = CompanyId::fromString('4ccc0005-0bdd-430b-8f45-264c3f1a2a02');

$cashBookId = CashBookId::fromString('d84835b0-7125-4f8f-b10a-957a0cc73089');

$data = UpdateCashBook::parameters(
    name: Name::fromString('Acme Inc.'),
    codaGenerationPeriodType: CodaGenerationPeriod::EveryDay,
);

$scrada->cashBook->update($companyId, $cashBookId, $data);
```

### Creating a cash book and linking a journal

```php
use Scrada\CashBook\Create\CreateCashBook;
use Scrada\CashBook\Type\Primitive\Name;
use Scrada\Core\Type\Primitive\Date;
use Scrada\Journal\Type\Primitive\JournalId;

$cashBookId = $scrada->cashBook->create($companyId, CreateCashBook::parameters(
    name: Name::fromString('Acme Inc.'),
    startDate: Date::fromString('2026-01-01'),
));

$journalId = JournalId::fromString('7b1f2c3e-5a6d-4e8f-9a0b-1c2d3e4f5a6b');

$scrada->cashBook->linkJournal($companyId, $journalId, $cashBookId);
$scrada->cashBook->unlinkJournal($companyId, $journalId);
```

### Adding cash book lines

Each line type has its own named constructor that only accepts (and requires) the inputs that apply to it,
e.g. a company name for `customer()` or the other cash book for `transferCashToCashOut()`.

```php
use Scrada\CashBook\AddLines\AddCashBookLines;
use Scrada\CashBook\AddLines\CashBookLine;
use Scrada\CashBook\Type\CashBookLines;
use Scrada\CashBook\Type\Primitive\Amount;
use Scrada\CashBook\Type\Primitive\Balance;
use Scrada\CashBook\Type\Primitive\CompanyName;
use Scrada\CashBook\Type\Primitive\InvoiceNumber;
use Scrada\Core\Type\Primitive\Date;

$data = AddCashBookLines::parameters(
    date: Date::fromString('2026-12-03'),
    startBalance: Balance::fromFloat(100.00), // the cash book's current balance
    lines: CashBookLines::including(
        CashBookLine::privateDeposit(Amount::fromFloat(50.00)),
        CashBookLine::customer(
            amount: Amount::fromFloat(25.50),
            companyName: CompanyName::fromString('Acme Inc.'),
            invoiceNumber: InvoiceNumber::fromString('2026-0042'),
        ),
    ),
    endBalance: Balance::fromFloat(175.50),
);

$lineIds = $scrada->cashBook->addLines($companyId, $cashBookId, $data);
```

### Adding journal lines

Journal (daily receipts) lines are either `miscellaneous()` or `correction()` lines, which cannot be mixed.
The matching VAT percentage is derived from the `VatType`, and the payment methods must add up to the total of the lines.

```php
use Scrada\Core\Type\Primitive\Date;
use Scrada\Journal\AddLines\AddJournalLines;
use Scrada\Journal\AddLines\JournalLine;
use Scrada\Journal\AddLines\JournalPaymentMethod;
use Scrada\Journal\Type\JournalLines;
use Scrada\Journal\Type\JournalPaymentMethods;
use Scrada\Journal\Type\Primitive\Amount;
use Scrada\Journal\Type\Primitive\CategoryId;
use Scrada\Journal\Type\Primitive\JournalId;
use Scrada\Journal\Type\Primitive\PaymentMethodId;
use Scrada\Journal\Type\Primitive\VatType;

$journalId = JournalId::fromString('f14a35ac-a11c-4dbe-b704-307723d1bf4e');

$data = AddJournalLines::parameters(
    date: Date::fromString('2026-12-03'),
    lines: JournalLines::including(
        JournalLine::miscellaneous(
            vatType: VatType::Belgium21,
            amount: Amount::fromFloat(121.00),
            categoryID: CategoryId::fromString('cbb3e834-4cef-456f-bfad-2c2b7681a957'),
        ),
    ),
    paymentMethods: JournalPaymentMethods::including(
        JournalPaymentMethod::payment(
            paymentMethodID: PaymentMethodId::fromString('b9178233-af72-4b05-a97e-e5d82c5b216c'),
            amount: Amount::fromFloat(121.00),
        ),
    ),
);

$result = $scrada->journal->addLines($companyId, $journalId, $data);

$result->journalLines;  // added journal line IDs
$result->cashBookLines; // added cash book line IDs (when the journal is linked to a cash book)
$result->message;       // optional warning from Scrada
```

### Invalid input

The SDK refuses to construct invalid objects. Input that violates one of Scrada's documented rules
(e.g. an empty list of lines, or payment methods that don't add up) throws an `InvalidArgumentException`
before any request is sent.

## Failures (exception handling)

The SDK uses exceptions as its medium to communicate failures.

```
ScradaException
├── CouldNotAuthenticate (Authentication Errors)
├── Throttled (Rate Limit Errors)
├── UnknownException (Connection Errors)
└── ValidationException (Request Errors)
    ├── CouldNotGetCompany
    ├── CouldNotUpdateCompany
    ├── CouldNotGetAllCashBooks
    ├── CouldNotUpdateCashBook
    ├── CouldNotAddCashBookLines
    ├── CouldNotAddJournalLines
    └── ...
```

```php
use Scrada\Company\Get\Failure\CouldNotGetCompany;

try {
    $company = $scrada->company->get($id);
} catch (CouldNotGetCompany $ex) {
    $logger->log($ex->getMessage());
}
```

### API failures

API interaction failures, i.e. exceptions of type `ValidationException`, 
always expose a special `ScradaError` object that contains the API's reasons for rejection:

```php
use Scrada\Company\Get\Failure\CouldNotGetCompany;

try {
    $company = $scrada->company->get($id);
} catch (CouldNotGetCompany $ex) {
    $scradaError = $ex->error;

    $logger->log($scradaError->defaultFormat); // Localized error text
}
```

## Rate limiting

The SDK is equipped with out-of-the-box capabilities to deal with Scrada's request constraints.
In order to make use of this, you will have to provide a [`PSR-16`](https://www.php-fig.org/psr/psr-16/) compatible cache store so the SDK
can keep track of its current state.

Chances are that you are going to use this SDK in conjunction with a popular web framework,
and most of them already have a PSR-16 compatible implementation of a cache store available:

```php
$store = Container::getInstance()->get('cache');

$scrada = Scrada::authenticate(
    Credentials::present(...)
)->withStore($store);
```

By default, a `Throttled` exception is thrown when a rate limit is hit. It tells you after how many seconds you can retry:

```php
use Scrada\RateLimiting\Failure\Throttled;

try {
    $company = $scrada->company->get($id);
} catch (Throttled $ex) {
    $queue->release($job, delay: $ex->retryAfterSeconds);
}
```

If you would rather have the SDK wait until the limit is released and then send the request, enable waiting mode:

```php
$scrada->waitWhenThrottled(); // wait until the limit is released
$scrada->failWhenThrottled(); // throw an exception (default)
```

Bear in mind that waiting blocks the current process, so it is best suited for queued jobs and CLI scripts.

## Localization 

You can use one of the available methods to change the API's language:

### Dutch

```php
$scrada->useDutch();
```

### English (default)

```php
$scrada->useEnglish();
```

### French

```php
$scrada->useFrench();
```

## Environment

You can use one of the available methods to change the API's environment:

### Production (default)

```php
$scrada->useProduction();
```

### Test

```php
$scrada->useTest();
```

## Retries

A request is retried once, after one second, when Scrada returns a server error (5XX) without an error code
or when the connection fails (e.g. a timeout). Only requests that Scrada processes at most once are retried,
because a failed request may still have been processed:

| Call | Retried | Why |
|------|---------|-----|
| `company->get()`, `cashBook->all()`, `cashBook->get()` | Yes | Read-only |
| `company->update()`, `cashBook->update()`, `cashBook->linkJournal()` / `unlinkJournal()` | Yes | Sending the same values twice has the same result |
| `pos->addReceipts()` | Yes | Scrada deduplicates on `receiptID`, or on `number` + date |
| `cashBook->addLines()` | Yes | Scrada rejects a replay because the start balance no longer matches |
| `journal->addLines()` | Only with `lastJournalLineID` | Scrada rejects a replay because the last line ID no longer matches; without it, the lines are booked twice |
| `cashBook->create()` | No | A replay creates a second cash book |

If the first attempt of a guarded write (`addLines()`) was processed but its response got lost, the retry fails with
`CouldNotAddCashBookLines` ("Incorrect start balance") or `CouldNotAddJournalLines` ("Last line ID … is not correct").
Check the cash book or journal before sending the lines again.

Rate limits (429) are not retried; see [Rate limiting](#rate-limiting).

## Timeouts

The SDK defaults to a 10 second timeout. 

## Implementation progress

| Resource         | Action                                                   |
| ---------------- | -------------------------------------------------------- |
| Cash book        | Get all cash books                                       |
|                  | Get cash book                                            |
|                  | Create cash book                                         |
|                  | Update cash book                                         |
|                  | Link journal to cash book                                |
|                  | Add lines                                                |
| Company          | Get company                                              |
|                  | Update company                                           |
| Journal          | Add lines                                                |
| POS              | Add receipts                                             |

While the SDK is battle-tested and production-ready, only a handful of API interactions have been implemented thus far.
Please bear in mind this is an unofficial SDK, so we have to prioritize available resources at this time.

However, always feel free to submit a feature or pull request!

## Testing

The tests are integration tests that run against Scrada's test environment.
Copy `tests/.env.example` to `tests/.env` and fill in your test credentials and IDs first:

| Variable                    | Value                                                         |
| --------------------------- | ------------------------------------------------------------- |
| `API_KEY`, `PASSWORD`       | Test environment credentials                                  |
| `COMPANY_ID`                | The test company                                              |
| `CASH_BOOK_ID`              | A cash book in that company                                   |
| `JOURNAL_ID`                | A journal in that company                                     |
| `JOURNAL_CASH_BOOK_ID`      | The cash book that journal is linked to (the tests relink it) |
| `JOURNAL_CATEGORY_ID`       | A VAT category of that journal                                |
| `JOURNAL_PAYMENT_METHOD_ID` | A payment method of that journal                              |

`create_cash_book` adds a new inactive cash book to the test company on every run, because the API cannot delete cash books.

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security

If you discover any security related issues, please email support@masmerise.be instead of using the issue tracker.

## Credits

- [Muhammed Sari](https://github.com/mabdullahsari)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
