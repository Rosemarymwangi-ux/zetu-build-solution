# Zetu Build Solutions

Zetu Build Solutions (ZBS) is a construction company based in Gatundu, Kiambu County, Kenya. The website foundation is being developed for the company's services, projects, enquiries and administration. The company tagline is **Building With Integrity**.

## Technology stack

- PHP 8+
- MySQL with InnoDB and utf8mb4
- PDO for database access
- HTML5, CSS3 and JavaScript for the responsive public pages and interactions
- XAMPP and Visual Studio Code for local development

## XAMPP setup

1. Install and start Apache and MySQL from the XAMPP Control Panel.
2. Place the project folder inside XAMPP's `htdocs` directory, for example `C:\xampp\htdocs\zetu-build-solution`.
3. Ensure the PHP `pdo_mysql` extension is enabled in the PHP configuration used by XAMPP.

## Create and import the database

1. Open `http://localhost/phpmyadmin/`.
2. Choose **Import**. Select `database/zbs_database.sql` and start the import. The SQL creates and selects the `zbs_database` database and creates the required tables.
3. Confirm that all 13 application tables are listed under `zbs_database`. The SQL seeds the service catalogue and basic company settings only; it does not create an administrator, project or testimonial.

Alternatively, import the SQL file with the MySQL command-line client:

```text
mysql -u root -p < database/zbs_database.sql
```

For a default XAMPP MySQL installation with an empty root password, omit `-p` and its prompt.

If this database was imported before the Services page update, import
`database/migrations/2026_12_29_add_service_catalogue_details.sql` once through phpMyAdmin.
It adds service activity and benefit fields and updates the existing service descriptions.

If the database was imported before the Projects, Gallery and enquiry form updates, also import
`database/migrations/2026_12_29_add_public_page_fields.sql` and
`database/migrations/2026_12_29_add_form_rate_limits.sql` once. They add a preferred quote start
date, a customer-name publication consent flag for testimonials, and the persistent form
rate-limit table. Existing testimonial names remain private by default.

If the database was imported before administrator sign-in rate limiting, import
`database/migrations/2026_12_29_add_admin_login_rate_limit.sql` once. It extends the existing
`form_rate_limits.form_type` enum with `admin_login` and preserves the public form values.

## Database configuration

`config/database.php` reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` from the process environment. Local XAMPP defaults are `127.0.0.1`, `3306`, `zbs_database`, `root` and an empty password. If your local values differ, set these variables in the Windows environment before starting XAMPP/Apache, or configure them in Apache's server configuration and restart Apache. Production must use a dedicated database account and credentials supplied outside source control; do not commit secrets.

Contact/quote form rate limiting, administrator login throttling, and first-admin provisioning
require a private `APP_KEY` containing at least 32 characters.
Generate a 64-character hexadecimal key with PHP:

```text
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Set the generated value as the Windows `APP_KEY` environment variable or an Apache `SetEnv APP_KEY`
value, then restart Apache. The application stores only an HMAC of the client IP for persistent
rate limiting; it never stores the raw IP in the rate-limit table.

`APP_ENV` controls error display (`development` by default; set to `production` to hide PHP errors from visitors). `BASE_URL` is optional and can be set to a path such as `/zetu-build-solution` or an absolute HTTP(S) URL without a query or fragment. When omitted, the application derives its path from the web server document root. Set `SITE_URL` to the canonical absolute site URL, including any project subdirectory (for example, `https://your-domain.example`), before production deployment; it is used for canonical and sitemap URLs.

## Run and verify

Open `http://localhost/zetu-build-solution/` (adjust for the actual folder name). After importing the schema and setting database configuration, open `http://localhost/zetu-build-solution/test-connection.php`. The diagnostic checks PHP, the PDO/MySQL connection, the selected database and every expected table. It reports no database credentials or raw connection errors.

Remove `test-connection.php` before production deployment. It returns 404 when `APP_ENV=production`, but should not remain deployed.

## Security notes

- Sessions use HTTP-only, SameSite=Lax cookies and enable strict session mode; cookies are marked Secure when HTTPS is active.
- Use `csrf_field()` in forms and `require_csrf_token()` when processing state-changing requests.
- Use `h()` for HTML output and PDO prepared statements for data values.
- Admin passwords are created with `password_hash()` and checked with `password_verify()`; hashes are rehashed when the configured algorithm changes. No default administrator credentials are included.
- After configuring the database and `APP_KEY`, create the first super administrator from a terminal with `C:\xampp\php\php.exe database\provision-first-admin.php`. The command prompts for the name, email and password, does not echo the password, refuses to create a second super administrator, and removes its own script after success.
- Admin sessions expire after 30 minutes idle or 8 hours absolute. The shared admin guard re-reads account status and role from the database on protected requests. Admin login attempts share the existing rate-limit table under the separate `admin_login` type; contact and quote limits are unchanged.
- Role capabilities are centralized in `admin_has_permission()`: editors can view the dashboard and manage published-content areas; admins additionally manage enquiries and settings; only super administrators can manage admin accounts. Each admin route must call `require_admin_page()` with the specific capability it needs.
- Apache `.htaccess` files disable directory listings and deny direct access to configuration, database, include, class and log directories. Ensure Apache allows `.htaccess` overrides (`AllowOverride All`) for these rules to take effect.
- Cookie consent records store a visitor hash rather than a raw IP address. Review retention and privacy requirements before production use.

## Current implementation status

**Stage 1 foundation:** database schema, initial service catalogue, application/database configuration, reusable helper and security primitives, PDO connection class, diagnostic connection test and setup documentation.

**Stage 3, Phase 1 authentication:** administrator login/logout, session expiry, account-status revalidation, role-based server-side permission checks, login CSRF protection, persistent login throttling, authentication event logging, and CLI-only first-super-admin provisioning are implemented. The first admin must be created from a CLI using the provisioning script; no administrator credentials are seeded.

**Not implemented:** admin dashboard workflows and content-management CRUD. These are reserved for Stage 3, Phase 2, subject to review and approval of Phase 1. Never put a plain-text password in the SQL dump.

**Stage 2 public pages:** the homepage and About Us, Services, Service Details, Projects, Project Details, Gallery, Testimonials, Contact, Request a Quote, Privacy Policy, Cookie Policy and Website Terms pages are implemented. Portfolio, gallery and testimonial content is read from published database records only; no sample projects or testimonials are seeded. Contact and quote forms use CSRF protection, server-side validation, HMAC-anonymized per-IP and session-based throttling, and prepared inserts. Project completion dates and testimonial ratings are shown only when stored; customer attribution requires the testimonial `name_public` consent flag. Cookie preferences are saved in the database, and the optional Google Maps frame is loaded only after a visitor chooses to load it. No analytics or advertising trackers are currently included.

The XML sitemap is available at `sitemap.php`; it includes public pages and published service/project details only. Update the `Sitemap:` URL in `robots.txt` to the production URL when deploying. The site uses the visitor's system font stack (with Inter preferred if already installed) and does not request Google Fonts from a third party.

The homepage construction photograph is a locally stored illustrative image sourced from [Unsplash](https://images.unsplash.com/photo-1504307651254-35680f356dfd?fit=crop&fm=jpg&w=1920&q=80). It is not presented as a ZBS project photo. The Services page uses it only as a clearly labelled fallback when a service has no valid local image. Add service-specific images under `assets/images/services/` and set `services.image_path` to a path relative to `assets/` to replace the fallback. Projects and gallery entries do not use this stock image.

## Production and audit notes

- Configure `SITE_URL`, `BASE_URL`, `APP_ENV=production`, database credentials and a private `APP_KEY` for the deployed hostname.
- Replace the local sitemap URL in `robots.txt` with the deployed absolute sitemap URL.
- Replace the zero-byte logo and favicon files with approved brand assets before launch.
- The illustrative homepage JPEG is about 597 KB in the current checkout; optimize it and verify its visual quality before production. Image optimization was not available in the local toolchain during this audit.
- Review the privacy, cookie and website terms pages against ZBS's actual data retention and operational practices and obtain appropriate local legal advice before launch.
- The diagnostic page is for local development only and must be removed before deployment.
