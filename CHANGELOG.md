# Changelog

All notable changes to `scrada-php-sdk` will be documented in this file.

## 2.2.1 - 2026-12-04

- Only requests that Scrada processes at most once are retried automatically. `cashBook->create()` and `journal->addLines()` without `lastJournalLineID` are sent once, because a retried request could be processed twice (see Retries in the README).
- A server error with a non-JSON body (e.g. a gateway error page) now throws `UnknownException` instead of a raw `JsonException`

## 2.2.0 - 2026-12-04

- Cash book: Get cash book (`$scrada->cashBook->get()`)
- Cash book: Create cash book (`$scrada->cashBook->create()`) returning the new `CashBookId`
- Cash book: Link journal to cash book (`$scrada->cashBook->linkJournal()` / `unlinkJournal()`)
- Responses with a bare JSON string body (e.g. a created ID) are now supported

## 2.1.0 - 2026-12-03

- Cash book: Add lines (`$scrada->cashBook->addLines()`) with a named constructor per line type
- Journal: Add lines (`$scrada->journal->addLines()`) with miscellaneous/correction lines, payment methods and cash book transactions
- Domain rules are enforced when constructing lines, so invalid input throws an `InvalidArgumentException` before any request is sent
- Added `waitWhenThrottled()` / `failWhenThrottled()` (default) to choose between waiting and failing when a rate limit is hit
- Rate limits now throw `Scrada\RateLimiting\Failure\Throttled` (with `retryAfterSeconds`) instead of `UnknownException`

## 2.0.0 - 2026-11-29

- Require PHP 8.6 (dropped PHP 8.5 support)
- Use partial function application when mapping receipt IDs
- CI runs on PHP 8.6
- Raised dev tooling minimums: Pint ^1.32.3, PHPStan ^2.3.7, PHPUnit ^13.4.8, phpdotenv ^5.8.1

## 1.1.1 - 2026-04-13

- Allow negative values in POS transactions

## 1.1.0 - 2026-04-13

- Added `Pos\VatType::OutsideScopeOfTax`
- Fixed `Pos\PaymentMethodType` 
- Fixed `Pos\PaymentType`

## 1.0.0 - 2026-03-26

- POS Add Receipts

## 0.2.0 - 2026-01-01

- Added PHP 8.5 support
- Removed PHP 8.4 support
- Use dedicated collections

## 0.1.0 - 2025-11-04

- Initial release
