# GoDaddy cPanel deployment

This project uses Laravel 12 and its standard `public/` web root. You do not need to move or edit `public/index.php`.

The first-run defaults for homepage copy, page catalogs and clinic details come from `config/homepage.php`, `config/pages.php` and `config/clinic.php`. Initialize organization-scoped CMS records with `php artisan cms:backfill-static {organization-slug}`; it inserts missing snapshots, imports bundled legacy images into that organization’s media library, and preserves existing content edits. Run `php artisan storage:link` and ensure the configured public storage disk is writable and served by the web server. Public pages, navigation, branding, favicon paths and CMS images then resolve through the organization CMS. CMS editors use `/workspace/{organization}/content` and need the existing `clinics.manage` permission. Map each production host to exactly one active organization in `organizations.settings.website_domains` before exposing tenant-specific content. Set deployment-specific `CLINIC_*` values in the server's private `.env` before initialization.

The appointment form currently opens the visitor's email application; it is not an online booking system. Set `CLINIC_EMAIL` to enable it. For in-site appointment storage or reliable email delivery, connect a booking backend before launch. Add verified patient reviews, consented result photos, real clinician biographies, clinic hours, and exact address details before publishing those sections.

## cPanel setup

1. In cPanel, select PHP 8.2 or newer for the domain and enable the PHP extensions required by Laravel, including `ctype`, `curl`, `fileinfo`, `mbstring`, `openssl`, and `tokenizer`. Enable `pdo_mysql` as well if you configure database-backed features.
2. Keep the Laravel project outside the publicly served directory, for example:

   ```text
   /home/CPANEL_USER/dental/       Laravel project (app, vendor, storage, .env, etc.)
   /home/CPANEL_USER/dental/public/  Set this as the domain's document root
   ```

3. In cPanel's **Domains** settings, set the domain's document root to the project's `public` directory. For the primary domain, if cPanel does not let you change its document root, ask GoDaddy support to change it or use a subdomain/addon domain whose document root can be set to this directory. Do not expose the Laravel project directory as the document root.

   If the repository is already deployed as a subfolder such as `/home/CPANEL_USER/public_html/endocare`, keep the project structure intact and retain the repository-root `.htaccess` and `index.php` shim. The shim loads `public/index.php` without moving or changing it, preserving `/endocare` as Laravel's URL base; the root rewrite serves public assets and sends application requests through the shim. In the production `.env`, set `APP_URL=https://casainfotech.com/endocare` (without a trailing slash) so generated links and assets use the subfolder URL, then run `php artisan config:clear` from the project directory. Pointing the domain document root directly to `endocare/public` remains the preferred, more isolated setup when cPanel allows it.
4. Deploy the repository with cPanel Git Version Control. Since Git intentionally ignores `vendor/`, run `composer install --no-dev --optimize-autoloader` in the project directory using cPanel Terminal. If the account does not provide Composer or Terminal, prepare a release package with `vendor/` for the server; do not expect Git to deploy that ignored directory.
5. In the project directory, configure `.env` for production:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.example
   CLINIC_NAME="Endocare Dental"
   CLINIC_PHONE=your_clinic_phone
   CLINIC_EMAIL=your_clinic_email
   CLINIC_ADDRESS="Your clinic address, Lucknow"
   CLINIC_HOURS="Add the clinic's opening hours"
   ```

   The CMS-backed public site requires its configured database and tenant rows. Configure `DB_CONNECTION=mysql` and the dedicated database credentials created in cPanel. If `.env` does not exist, copy `.env.example` to `.env` in cPanel File Manager and set the production values. If cPanel Terminal is unavailable, run `php artisan key:generate --show` on a trusted local copy of the project and paste its output as the server's `APP_KEY` value in `.env`; this command prints a key without changing the local `.env`. If `bootstrap/cache/config.php` exists after changing `.env`, delete that single cache file in File Manager so Laravel reloads the settings. Keep the generated `APP_KEY` for future deployments; replacing it invalidates encrypted sessions and data. Never commit or share the production `.env` or its key.
6. Make `storage/` and `bootstrap/cache/` writable by the PHP process. Run `php artisan migrate --force`, provision the organization and host mapping, run `php artisan storage:link`, then run `php artisan cms:backfill-static {organization-slug}` for the intended tenant. Confirm `/`, public image loading, and the organization CMS content before launch. Do not run the backfill against an unintended tenant.

For frontend assets, build with `npm run build` before deployment if Node.js is unavailable on the server. `public/build/` is deliberately not ignored so the compiled assets can be committed and deployed; `node_modules/` remains ignored.

With a dedicated public document root, serve the contents of `public/`; Laravel's application files and `.env` should remain outside it. The included `public/.htaccess` handles normal Laravel URL routing on Apache. For the subfolder layout, the repository-root `.htaccess` and `index.php` shim are required in addition to `public/.htaccess`.
