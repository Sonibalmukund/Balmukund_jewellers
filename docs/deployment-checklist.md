# Production deployment checklist

1. Set `APP_ENV=production`, `APP_DEBUG=false`, the final `APP_URL`, and a unique `APP_KEY`.
2. Configure the production database, run `php artisan migrate --force`, and create the first admin with `php artisan app:create-admin`.
3. Serve the project over HTTPS and set `SESSION_SECURE_COOKIE=true`.
4. Keep `SESSION_HTTP_ONLY=true` and `SESSION_SAME_SITE=lax`.
5. Run `npm ci && npm run build` before deployment.
6. Run `php artisan optimize`, ensure the queue/cache/session stores are available, and give the web server write access only to `storage` and `bootstrap/cache`.
7. Point the web-server document root to `public`; never expose the repository root or `.env`.
8. Configure automated database and uploaded-image backups and periodically test restoration.
9. Verify `/up`, admin login, customer login, bill creation, receipt allocation, PDF output, CSV export and PWA installation.
10. Review application logs, failed jobs, disk space and backup status regularly.

The service worker caches only public static assets. Authenticated pages, invoices, payments and customer data remain network-only and use private no-store response headers.
