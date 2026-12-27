# Import / Export Management System

A PHP and MySQL web application whose source includes modules for employee management, import/export records, shipments, locations, weight categories, dashboards, and related CRUD operations.

## Technology

- PHP
- MySQL / MariaDB
- HTML, CSS and JavaScript
- Bootstrap-based dashboard assets

## Local setup (development)

1. Install a local PHP/MySQL environment such as XAMPP or an equivalent stack.
2. Create a database named `import_export`.
3. Import `DB/schema-only.sql` to create the table structure.
4. Set `IEMS_DB_HOST`, `IEMS_DB_USER`, `IEMS_DB_PASSWORD`, and optionally `IEMS_DB_NAME` in the web-server environment. Use a least-privilege application database account; `connect.php` intentionally has no root/default-password fallback.
5. Place the project under your local web server document root and open it through the local server.
6. The provided `DB/schema-only.sql` is incomplete and creates only `tbl_employee`. Do not expect the complete application to run until you restore the missing schema for the exports, shipments, locations, weight categories, and other referenced tables. The visible `register.php` page is currently a static template, not a working account-creation workflow.

## Privacy and excluded files

The original archive included a demo-credentials text file and employee seed records containing names, dates of birth, email addresses, and password hashes. Those credentials and records were removed. `DB/schema-only.sql` contains only the `tbl_employee` table structure from the supplied database dump; it does not contain employee records or password hashes. The PHP source references additional import/export/shipment-related tables that were not present in that dump, so the database schema supplied here is incomplete.

No real credentials, employee exports, or production database dumps should be committed. The `.gitignore` excludes local configuration, SQL dumps, logs, and generated files while allowing the sanitized schema file.

## Notes

This is a source-code snapshot prepared for version control. The application has not been security-audited or deployment-tested as part of this packaging step. Review authentication, authorization, input validation, and database connection handling before exposing it to the internet.


## Security remediation — Phase 1

This branch adds centralized session setup and administrator checks to selected management pages and mutation endpoints, parameterized delete/update/insert operations, environment-based database configuration, session ID rotation after login, safer login error messaging, and a PHP syntax-check workflow. New employee registrations are assigned the ordinary `employee` role; role assignment is no longer taken from submitted form data. Export ownership, tariff, duration and total are now derived server-side from the signed-in employee and shipment tariff table; export detail access is limited to the owner or an administrator. The sanitized schema now allows password hashes up to 255 characters.

Set `IEMS_DB_HOST`, `IEMS_DB_USER`, `IEMS_DB_PASSWORD`, and optionally `IEMS_DB_NAME` in the web-server environment. Do not use a database administrator account for the application.

**Still required:** complete a page-by-page role/ownership review and output-escaping review, restore the complete schema for exports/locations/shipments/weight categories, complete the import and partner workflows, implement database-backed integration tests, and review legacy UI/dependencies. The supplied schema remains incomplete, so full application behavior cannot yet be verified. This is not a complete security audit.


## Phase 2 security work

- CSRF tokens are generated per session, included in POST forms and validated by POST-only mutation handlers.
- Protected dashboard and import placeholder pages use the shared session guard, including an idle-session timeout.
- Shipment creation now uses validated input and a prepared statement.
- Employee export listings are restricted to the signed-in employee; administrators can review all records.
- Export editing is restricted to the owner or an administrator. Tariff cost and duration are recalculated from the shipment table; employee ownership cannot be changed through the form.
- A non-functional contact-partner shortcut was removed from the exports screen.
- Helper smoke tests are included. Full database installation remains blocked by the incomplete supplied schema.


### Security helper checks

Run `bash tests/security-smoke.sh` to verify CSRF token generation, valid-token acceptance, invalid-token rejection, and role-check rejection using the PHP CLI. These are helper smoke tests, not full application integration tests.


## Phase 3 database and integration preparation

- `DB/schema-only.sql` is a candidate clean-install schema reconstructed from the current application source. Do not execute it on an existing database. Read `DB/README_DATABASE.md` first.
- `tools/create-first-admin.php` creates the initial administrator only from the command line and requires one-time environment variables. It refuses to create another administrator after one exists.
- `tests/` contains PHP helper tests, a schema contract check, and a MySQL integration smoke test that rolls back synthetic shipment/export data. The live MySQL test is configured in `.github/workflows/php-ci.yml`; it was not run in the local preparation environment.
- The Imports navigation screen is still a template/chart page, and `table_imports.php` / `contact_partner.php` are empty. Import processing is not implemented.

## Repository maintenance

- Dependabot checks GitHub Actions dependencies weekly.
- This project has no Composer manifest in the supplied source; PHP runtime dependencies are currently provided by the PHP runtime and MySQLi extension.
- Generated CSV/Excel/PDF exports and local SQL backups are excluded by `.gitignore`.
- See `SECURITY.md` before reporting a vulnerability and review the Phase 3 database assumptions before installation.
