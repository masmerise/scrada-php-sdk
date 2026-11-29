# Changelog

All notable changes to `scrada-php-sdk` will be documented in this file.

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
