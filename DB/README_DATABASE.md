# Import/Export database setup (Phase 3)

## What this schema is

`schema-only.sql` is a **candidate clean-install schema** reconstructed from the current PHP source. The original supplied SQL dump only created `tbl_employee`; it did not define `locations`, `weight_categories`, `shipments`, or `exports`, although the application queries all five tables.

The candidate schema includes those application-used tables, indexes, route/tariff uniqueness, basic CHECK constraints, and foreign keys. It deliberately contains no accounts and no personal data.

## Important assumptions to review

1. The application looks up a shipment tariff by `(departure_location_id, arrival_location_id, weight_category_id)` with `LIMIT 1`. The schema therefore makes that tuple unique. Confirm that there is only one tariff per route/category and that tariffs do not vary by date or transport mode.
2. `weight_category_id = 1` is treated by existing code as a flat charge; other categories multiply unit cost by weight. This is a business rule currently hard-coded in PHP. Confirm the actual rule and replace the ID check with a configured pricing type before production.
3. Monetary fields use `DECIMAL`; confirm the currency and rounding policy before financial use.
4. `duration` is stored as text because existing forms accept human-readable values. A future design should use a numeric duration and a controlled unit (hours/days).
5. Foreign keys use `ON DELETE RESTRICT` so referenced employees, locations and categories cannot be accidentally removed while shipment/export records exist.
6. The code currently uses MySQLi and expects PHP's `mysqli` extension.

## Clean installation

1. Create a dedicated database user with permission only on `import_export`.
2. Execute `DB/schema-only.sql` using MySQL 8.0+ or MariaDB 10.4+.
3. Configure `IEMS_DB_HOST`, `IEMS_DB_USER`, `IEMS_DB_PASSWORD`, and optionally `IEMS_DB_NAME` in the web-server environment.
4. Use the CLI bootstrap tool to create the first administrator. The bootstrap password is supplied only through an environment variable and is never hard-coded in the repository.
5. Remove the bootstrap environment variables after successful creation.
6. Add locations and weight categories through the administrator interface, then configure one shipment tariff for each supported route/category.
7. Test employee creation, shipment setup, export creation/editing, list visibility, and deletion restrictions using synthetic records.

## Existing database migration warning

Do not run this clean-install script against an existing database. Export a schema-only backup first, compare table definitions and constraints, resolve duplicate employee codes/emails and duplicate tariffs, then create a separately reviewed migration. The project does not include enough evidence to safely migrate unknown existing data automatically.

## Validation status

The schema contract was checked against table names and column names used in the PHP source. It was **not executed against a live MySQL/MariaDB server** in the preparation environment because a server and PHP's MySQLi extension were unavailable. Run it in a disposable local database before using it for any actual deployment.
