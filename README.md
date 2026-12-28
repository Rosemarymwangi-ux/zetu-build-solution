# Zetu Build Solutions

Zetu Build Solutions (ZBS) is a construction company based in Gatundu, Kiambu County, Kenya. The website foundation is being developed for the company's services, projects, enquiries and administration. The company tagline is **Building With Integrity**.

## Technology stack

- PHP 8+
- MySQL with InnoDB and utf8mb4
- PDO for database access
- HTML5, CSS3 and JavaScript (frontend implementation is a later stage)
- XAMPP and Visual Studio Code for local development

## XAMPP setup

1. Install and start Apache and MySQL from the XAMPP Control Panel.
2. Place the project folder inside XAMPP's `htdocs` directory, for example `C:\xampp\htdocs\zetu-build-solution`.
3. Ensure the PHP `pdo_mysql` extension is enabled in the PHP configuration used by XAMPP.

## Create and import the database

1. Open `http://localhost/phpmyadmin/`.
2. Choose **Import**. Select `database/zbs_database.sql` and start the import. The SQL creates and selects the `zbs_database` database and creates the required tables.
3. Confirm that all 12 application tables are listed under `zbs_database`. The SQL seeds the service catalogue and basic company settings only; it does not create an administrator, project or testimonial.

Alternatively, import the SQL file with the MySQL command-line client:

```text
mysql -u root -p < database/zbs_database.sql
```

For a default XAMPP MySQL installation with an empty root password, omit `-p` and its prompt.

## Database configuration

`config/database.php` reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` and `DB_PASSWORD` from the process environment. Local XAMPP defaults are `127.0.0.1`, `3306`, `zbs_database`, `root` and an empty password. If your local values differ, set these variables in the Windows environment before starting XAMPP/Apache, or configure them in Apache's server configuration and restart Apache. Production must use a dedicated database account and credentials supplied outside source control; do not commit secrets.

`APP_ENV` controls error display (`development` by default; set to `production` to hide PHP errors from visitors). `BASE_URL` is optional and can be set to a path such as `/zetu-build-solution` or an absolute HTTP(S) URL without a query or fragment. When omitted, the application derives its path from the web server document root.

## Run and verify

Open `http://localhost/zetu-build-solution/` (adjust for the actual folder name). After importing the schema and setting database configuration, open `http://localhost/zetu-build-solution/test-connection.php`. The diagnostic checks PHP, the PDO/MySQL connection, the selected database and every expected table. It reports no database credentials or raw connection errors.

Remove `test-connection.php` before production deployment. It returns 404 when `APP_ENV=production`, but should not remain deployed.

## Security notes

- Sessions use HTTP-only, SameSite=Lax cookies and enable strict session mode; cookies are marked Secure when HTTPS is active.
- Use `csrf_field()` in forms and `require_csrf_token()` when processing state-changing requests.
- Use `h()` for HTML output and PDO prepared statements for data values.
- Admin passwords must be created with `password_hash()`; authenticate them with `authenticate_admin()` / `password_verify()`. No default administrator credentials are included.
- Apache `.htaccess` files disable directory listings and deny direct access to configuration, database, include, class and log directories. Ensure Apache allows `.htaccess` overrides (`AllowOverride All`) for these rules to take effect.
- Cookie consent records store a visitor hash rather than a raw IP address. Review retention and privacy requirements before production use.

## Current implementation status

**Stage 1 foundation:** database schema, initial service catalogue, application/database configuration, reusable helper and security primitives, PDO connection class, diagnostic connection test and setup documentation.

**Not implemented:** public frontend pages, admin dashboard workflows, form submission handling, production deployment configuration and account provisioning. No administrator account is included; add one through a protected setup process before enabling admin access. Never put a plain-text password in the SQL dump.

**Stage 2 frontend foundation:** the public stylesheets provide ZBS design tokens, responsive layout utilities, reusable section headings/buttons/cards, accessible focus states, and reduced-motion support. Shared public header/navigation includes are implemented with active-page indication, a quote call-to-action, and an accessible responsive menu. The homepage presents the published service catalogue and only published database projects. The About Us page contains the company profile, mission, vision, values, approach and workmanship commitments; other public page content remains unimplemented.

The homepage construction photograph is a locally stored illustrative image sourced from [Unsplash](https://images.unsplash.com/photo-1504307651254-35680f356dfd?fit=crop&fm=jpg&w=1920&q=80). It is not presented as a ZBS project photo.
