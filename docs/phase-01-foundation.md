# Phase 1 - Foundation

Status: implementation complete. The suite passes on the available PHP 8.2.12 CLI; repeat it on the required PHP 8.3 deployment runtime before production release.

## Scope completed

- Laravel 12 project target with PHP `^8.3`, MySQL as the application default, `Asia/Kolkata` timezone, and an in-memory SQLite test database.
- Bootstrap 5.3 and Popper are the only CSS framework dependencies; the unused Tailwind/Vite integration was removed.
- Additive financial schema for users, customers, invoice sequences, invoices/items/charges, payments/allocations, gallery, settings, and audit logs.
- Decimal-safe invoice and payment services, locked number generation, payment allocation, reversal, advances, balance aggregates, duplicate mobile policy, and secure gallery storage.
- Separate `/admin/login` and `/customer/login` entry points using the same web guard with explicit role credentials.
- Customer login requires a deliberately linked `customers.user_id`; admins can explicitly enable portal access and create credentials from the customer form.
- Login attempt throttling, session regeneration, CSRF-protected forms, role middleware, guest redirection, login metadata, and logout invalidation.
- Admin policy bypass and customer ownership policies for customer, invoice, and payment records.
- Factories, realistic demo seeder, database tests, payment tests, policy tests, and authentication boundary tests.
- All seven migrations are applied to the local `balmukund` MySQL database without demo data.

## Verification result

- `php artisan test`: 18 tests passed, 67 assertions.
- `npm run build`: production Bootstrap/Vite bundle built successfully.
- Laravel Pint: passed.
- Composer validation: passed.
- Production npm dependency audit: zero known vulnerabilities.

The temporary foundation dashboard is intentionally minimal. The fixed sidebar, header, breadcrumb, footer, gold-and-white design system, responsive navigation, and reusable Blade layout belong to Phase 2.

## Main changed paths

- `composer.json`, `package.json`, `vite.config.js`, `.env.example`
- `bootstrap/app.php`, `config/app.php`, `config/database.php`, `config/billing.php`
- `database/migrations/*`, `database/factories/*`, `database/seeders/*`
- `app/Models/*`, `app/Services/*`, `app/Policies/*`
- `app/Http/Controllers/Auth/AuthenticatedSessionController.php`
- `app/Http/Requests/Auth/LoginRequest.php`
- `app/Http/Middleware/EnsureUserHasRole.php`
- `resources/views/auth/login.blade.php`
- `resources/views/foundation/dashboard.blade.php`
- `resources/css/app.css`, `resources/js/app.js`
- `tests/Feature/BillingFoundationTest.php`
- `tests/Feature/FoundationAuthenticationTest.php`

## Install and verify

Use PHP 8.3 and MySQL 8 in the target environment:

```powershell
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan app:create-admin
npm run build
php artisan test
```

For clearly marked local demonstration data only:

```powershell
php artisan db:seed --class=BalmukundDemoSeeder
```

Do not run the demo seeder in production. Change the seeded admin password immediately in any persistent development environment.

## Deferred to later phases

- Phase 2: application shell, sidebar, header, breadcrumb, footer, responsive tables and theme.
- Phase 3 onward: customer screens, billing screens, payment screens, past bills, Gujarati print/PDF, gallery UI, customer portal, reports, and final end-to-end acceptance tests.
