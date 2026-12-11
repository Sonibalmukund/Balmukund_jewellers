# Phase 2 - Application layout

Status: complete and verified.

## Delivered

- Fixed desktop sidebar with persistent collapse preference and an always-visible expand/collapse control.
- Mobile off-canvas sidebar with overlay, Escape-key close, body scroll lock, and accessible expanded state.
- All required navigation entries: Dashboard, Create Bill, Past Bills, Customers, Pending Payments, Payment History, Jewellery Gallery, Reports, and Settings.
- Future-phase entries are visibly staged and disabled instead of linking to unfinished or fake pages.
- Sticky header containing the page title and administrator profile/logout control.
- Reusable breadcrumb, footer, alert, icon, statistic-card, empty-state, search-toolbar, table, status, and Bootstrap pagination styles.
- Gold, warm-white, charcoal, success, and pending design tokens with responsive and reduced-motion behavior.
- Restyled admin/customer login using the same brand system.
- Real dashboard aggregates for customers, invoices, billed, received, pending, today sales, and today collections.
- Recent issued bills with derived payment status and recent posted payments with customer and receipt context.
- Responsive financial tables and print rules that hide the application chrome.

## Main implementation paths

- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/auth.blade.php`
- `resources/views/partials/sidebar.blade.php`
- `resources/views/partials/header.blade.php`
- `resources/views/partials/footer.blade.php`
- `resources/views/components/ui/*`
- `resources/views/admin/dashboard.blade.php`
- `resources/views/auth/login.blade.php`
- `resources/css/app.css`
- `resources/js/app.js`
- `app/Http/Controllers/Admin/DashboardController.php`
- `app/Services/DashboardService.php`
- `tests/Feature/PhaseTwoLayoutTest.php`

## Verification

- `php artisan test`: 21 tests passed, 82 assertions.
- Laravel Pint: passed.
- `npm run build`: production Vite bundle built successfully.
- Desktop browser QA at 1440 x 900: expanded and collapsed sidebars, aggregates, recent bill table, and payment list verified.
- Mobile browser QA: single-column statistics, off-canvas navigation, overlay, and narrow login layout verified.
- Gujarati customer text rendered correctly in the recent bill/payment content.

## Deferred to Phase 3

Customer management routes, search, pagination, create/edit forms, duplicate-mobile interaction, and inline customer selection remain for the Customers phase. When a module is implemented, its existing staged sidebar item will automatically become a real link once its named route exists.
