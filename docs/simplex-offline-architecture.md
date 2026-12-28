# Simplex Offline POS — Architecture Decision Record

Date: 2026-12-28
Status: Accepted as the implementation direction; subject to build validation.

## Decision

Deliver three deployable targets without changing the SaaS production deployment:

1. The existing `master` branch remains the SaaS application and keeps MySQL.
2. This isolated feature branch becomes the Windows desktop product, using NativePHP Desktop v2.
3. Android/iOS are a separate NativePHP Mobile v4 host application with its own Composer root.

The desktop and mobile hosts may share extracted, framework-compatible Simplex business/domain code and tests. They must not share a Composer root that installs both NativePHP runtime packages.

## Why separate hosts

The current NativePHP Desktop v2 package metadata declares conflicts with `nativephp/mobile` (as well as legacy NativePHP runtime packages). Installing Desktop v2 and Mobile v4 into one Composer dependency graph is therefore not a supported configuration.

Desktop v2 currently supports Laravel 11/12 and PHP 8.3/8.4. Mobile v4's documented runtime bundles PHP 8.4. The existing application is Laravel 9 with a broad legacy dependency graph. It cannot be made compatible by adding NativePHP packages alone.

## Repository boundary

The `master` branch is the SaaS application and remains untouched. This feature branch is a separate product line: its root Laravel application will become the Windows desktop host. This avoids duplicating the entire legacy application just to create the first native target.

The first native deliverable is Windows Desktop. Mobile will be a separate host under `apps/mobile`, with its own Composer manifest/lock. Shared business logic will be extracted into `packages/simplex-core` only after it has stable tests and clear boundaries.

Target layout:

- Repository root on this feature branch: NativePHP Desktop host.
- `apps/mobile`: NativePHP Mobile host, independent Composer manifest/lock and platform configuration.
- `packages/simplex-core`: extracted business rules and shared application services, with no NativePHP runtime dependency.
- `master`: SaaS host, unchanged operationally.

Do not move controllers/models wholesale into a shared package. Extract business operations behind tested service interfaces in small slices. Keep host-specific authentication, sessions, routing, UI, printing, and file access in each host.

## Offline data and storage rules

Each installation is a standalone business environment:

- SQLite database on the device.
- Local product/media files and generated documents.
- No network dependency for login, product lookup, sales, payments, stock, or invoice generation.
- No LAN server and no automatic synchronization.
- Manual backup/export and restore/import are supported, with validation and rollback-safe restore.
- Customer data must live in an OS-provided per-user application-data directory, never in the install directory or packaged app resources.

A storage abstraction must replace direct `public_path('uploads/...')` and `storage_path(...)` assumptions in the native hosts while preserving SaaS paths and public image rendering.

## Release gates

A feature is not considered implemented merely because it compiles. Each release target must pass:

1. Dependency resolution from its committed lockfile.
2. PHP syntax and static checks.
3. Fresh install and database migrations on its target SQLite version.
4. Business regression tests for sales, edits, purchases, returns, partial/advance payments, register, stock, tax/discount/shipping/timbre totals, reports, and receipts.
5. Offline verification with network disabled.
6. Persistence verification across app restart and app upgrade.
7. Backup/restore verification on a separate clean installation.
8. Windows installer smoke test (desktop) or device build/install test (mobile).

No release is marked complete until the relevant target-platform gates have actually run.

## Immediate implementation order

1. Establish CI and dependency reproducibility without changing SaaS behavior.
2. Upgrade the desktop host's Laravel/dependency stack in a dedicated slice while preserving MySQL for development.
3. Introduce regression tests and extract business operations behind service boundaries.
4. Prove NativePHP Desktop startup, local session, SQLite connection, persistent data directory, asset loading, and printing.
5. Port business workflows to SQLite incrementally and run regression tests after each slice.
6. Build first-run setup, backup/restore, Windows installer and upgrade safety.
7. Build the separate Mobile host on PHP 8.4, reusing only the tested shared core, then implement mobile-specific POS screens.

## Known blockers

- This branch's root `composer.json` targets Laravel 9 / PHP 8.0 and contains many packages that require individual compatibility review.
- Root `.gitignore` originally ignored `composer.lock`; that ignore rule has now been removed on this branch. A lockfile still needs to be generated and validated by Composer.
- No `.env.example` is tracked.
- Existing tests do not characterize the financial and stock workflows.
- Existing schema and queries include MySQL-specific constructs; SQLite support is not established.
- Existing product/media paths assume files under `public/uploads`.
- NativePHP install/build commands, Composer resolution, PHP tests, Windows packaging and mobile builds have not yet been run in this environment.

## Safety of changes

Do not add either NativePHP package to the root Composer manifest. Do not switch the root application's default DB connection to SQLite. Do not change financial calculations as part of the framework/runtime migration. Keep each deployable host's dependency graph and lockfile independent.
