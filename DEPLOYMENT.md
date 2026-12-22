# GoDaddy cPanel deployment

This project uses Laravel 12 and its standard `public/` web root. You do not need to move or edit `public/index.php`.

The homepage sections are data-driven from `config/homepage.php`; clinic identity and contact fields are in `config/clinic.php`. Edit those data files rather than the Blade markup when changing copy, services, FAQs, reviews, results, clinician profiles, or guides. This is config-driven today, not an admin CMS, and can be moved to database-backed content later without rebuilding the layout. Set the `CLINIC_*` values in the server's private `.env` before launch.

The appointment form currently opens the visitor's email application; it is not an online booking system. Set `CLINIC_EMAIL` to enable it. For in-site appointment storage or reliable email delivery, connect a booking backend before launch. Add verified patient reviews, consented result photos, real clinician biographies, clinic hours, and exact address details before publishing those sections.

## cPanel setup

1. In cPanel, select PHP 8.2 or newer for the domain and enable the PHP extensions required by Laravel, including `ctype`, `curl`, `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, and `tokenizer`.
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
   DB_CONNECTION=mysql
   DB_HOST=localhost
   DB_PORT=3306
   DB_DATABASE=your_cpanel_database
   DB_USERNAME=your_cpanel_database_user
   DB_PASSWORD=your_database_password
   ```

   Use the database name and user created in cPanel's **MySQL Database Wizard**. Set a unique `APP_KEY` with `php artisan key:generate --force` on the server, or preserve the key generated for this deployment. Never commit or share the production `.env`.
6. Make `storage/` and `bootstrap/cache/` writable by the PHP process. From the project directory, run `php artisan migrate --force` if the app has database migrations.

For frontend assets, build with `npm run build` before deployment if Node.js is unavailable on the server. `public/build/` is deliberately not ignored so the compiled assets can be committed and deployed; `node_modules/` remains ignored.

The document root should serve the contents of `public/`; Laravel's application files and `.env` must remain outside it. The included `public/.htaccess` handles normal Laravel URL routing on Apache.
