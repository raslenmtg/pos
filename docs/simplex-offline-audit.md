# Simplex Offline POS — Initial Repository Audit

Date: 2026-12-28

Repository: https://github.com/raslenmtg/pos  
Audit branch: `feature/simplex-offline-foundation`  
Base: `master` at `844f68a31a4be95903018aa01dda8cf642cb9343`

## Product scope

This branch is for the independent, single-device Simplex Offline product family:

- Windows desktop: NativePHP Desktop.
- Android/iOS: NativePHP Mobile, after the desktop foundation is proven.
- Each installation owns one local SQLite database and its own local files.
- No SaaS dependency, synchronization, LAN server, or cloud requirement for core POS operations.
- Existing SaaS production remains on its current deployment and database.

## Repository facts verified

- The repository default branch is `master`.
- `composer.json` currently requires `laravel/framework: ^9.51` and `php: ^8.0`.
- `config/database.php` already defines both MySQL and SQLite connections; MySQL is the default.
- The SQLite connection currently uses `database_path('database.sqlite')` and enables foreign-key constraints by default.
- `config/queue.php` defaults to the synchronous queue driver.
- `config/filesystems.php` defaults to a local disk rooted at `public/uploads`.
- `config/constants.php` defines an mPDF temporary path under `storage/app/pdf`.
- Product and media models/controllers contain direct `public_path('uploads...')` paths.
- `composer.lock`, `package.json`, and `.env.example` are not present in the repository tree at this base commit.
- The repository contains approximately 3,303 tracked tree entries, including 2,098 PHP files and 339 migration files across the application and modules.
- The only PHP test files are the Laravel example test scaffolding; there is no meaningful regression suite for sales, payments, stock, accounting, or reports at present.

## Compatibility risks identified

### 1. Laravel and Composer modernization

The current Laravel 9 dependency set is not ready for the NativePHP target runtime. The dependency graph needs a controlled upgrade and compatibility review before NativePHP is introduced.

Notable dependencies requiring explicit Laravel/PHP compatibility checks include:

- Laravel Passport 11
- Laravel Modules 9
- Spatie Permission 5
- Yajra DataTables 9
- Laravel Excel
- DomPDF and mPDF
- ESC/POS printing
- Sentry Laravel
- legacy Laravel UI / Collective HTML integrations
- the custom nwidart menu repository

The absence of a committed Composer lockfile is a reproducibility risk. The modernization work must produce and commit a tested lockfile rather than allowing each build to resolve a different dependency graph.

### 2. SQLite compatibility is not established

Having an SQLite connection in Laravel configuration does not establish application compatibility.

Initial code-search findings in application code include:

- MySQL `IF(...)` expressions in transaction, account, report, and POS queries.
- `DATE_FORMAT(...)` expressions in application queries.
- `IFNULL(...)` usage.
- `GROUP_CONCAT(... ORDER BY ... SEPARATOR ...)` usage.
- `CONCAT(...)` expressions.
- Correlated subqueries and raw SQL in financial and stock-related paths.

Examples were found in `app/Utils/TransactionUtil.php`, `app/Http/Controllers/ReportController.php`, `ContactController.php`, `AccountController.php`, `GroupedInvoiceController.php`, and `SellPosController.php`.

The migration tree also contains many historical schema changes. Initial code search found 34 migrations using enum declarations and 43 migration files containing `DB::statement`. These need to be inspected individually; some may be compatible, while others may depend on MySQL-specific ALTER/UPDATE syntax.

No database engine switch should be made until these queries and migrations have been inventoried and tested.

### 3. Persistent file storage needs a desktop-aware design

The current default local filesystem disk points to `public/uploads`. Product and media code also constructs paths directly with `public_path('uploads')`.

That path is inside the application bundle and is not a safe location for customer data in an installed desktop application.

Desktop/mobile builds need a persistent per-user application-data directory for:

- SQLite database
- product images and uploaded media
- generated invoices and documents
- PDF temporary files
- backups
- logs

All code that reads or writes business files must use a consistent storage abstraction. Existing public asset URLs and invoice rendering must continue to work with that storage location.

### 4. Offline feature boundaries

The Composer dependencies and application contain cloud and payment integrations (WooCommerce, Twilio, Pusher, payment gateways, AWS/GCS/Dropbox, and other external services).

These must not be removed blindly from the shared SaaS application. The desktop/mobile deployment should instead identify which integrations are optional, disable or hide network-dependent operations in offline mode, and ensure that core POS workflows never wait for external services.

A license helper named `pos_boot()` exists, but its install-controller invocation is commented out in the inspected code. The `IsInstalled` middleware also has a commented remote callback and is not registered in the current HTTP kernel route middleware. A complete license/network audit is still required before implementing offline licensing.

### 5. Test coverage is a release blocker

The existing test suite does not cover the business-critical workflows. SQLite migration must be accompanied by regression tests for at least:

- sales and sale edits
- purchases and purchase returns
- partial payments, advance payments, and customer/supplier balances
- cash register movements
- stock deductions, returns, adjustments, and transfers
- discounts, VAT, FODEC, timbre fiscal, shipping and invoice totals
- profit/loss and inventory reports
- invoice/receipt generation

Tests must assert persisted records and calculated totals, not just HTTP response success.

## Recommended implementation sequence

1. **Baseline and test harness:** establish a reproducible dependency install and create business-critical characterization tests against the existing MySQL behavior.
2. **Laravel/PHP modernization:** upgrade on this isolated branch while keeping MySQL. Do not mix the database migration into the framework upgrade.
3. **NativePHP Desktop proof of concept:** launch the existing application in a desktop window with MySQL still used only in development, proving routing, sessions, cookies, asset loading, printing and shutdown behavior.
4. **SQLite compatibility:** adapt queries and migrations incrementally, running the new regression suite after each area.
5. **Persistent storage abstraction:** move customer-owned files and database to NativePHP application-data paths without breaking current SaaS storage.
6. **Desktop onboarding and packaging:** first-run business setup, bundled runtime, installer, backups, restore and safe application updates.
7. **Mobile target:** reuse the compatible business services and persistence rules, but implement a separate mobile POS interface and test Android first.

## Guardrails

- Never modify `master` for this project.
- Keep SaaS behavior and production deployment unchanged.
- Do not change transaction calculations as part of infrastructure migration unless a regression test proves the existing behavior and the replacement behavior match.
- Do not remove payment/cloud integrations from the shared Composer project without confirming their SaaS use and designing deployment-specific registration.
- Do not put customer data inside the install directory or packaged application.
- Do not release an SQLite build until all critical financial and stock regression tests pass.

## Audit status

This is an initial static repository audit based on the GitHub tree and selected source files/code searches. No local Composer install, PHP test run, migration run, Windows package build, or mobile build has been performed in this audit. Findings involving runtime behavior must be validated in a local checkout before implementation.
