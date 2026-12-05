# Muhoko Dairy Farm

Muhoko Dairy Farm is a responsive farm-management application for tracking herd information, milk production and sales, animal health, breeding, and farm performance.

## Features

### Dashboard

- At-a-glance cards for herd size, heifers, pregnant and lactating cows, milk production, and milk sales.
- Herd distribution pie chart.
- Average daily production by cow.
- Daily production trend for the last 30 days.
- Milk sales trend for the last six months.

### Herd and animal management

- Separate herd lists for All, Calves, Heifers, Bulls, Lactating, Dry, Pregnant, and Sold animals.
- Search by tag, name, or breed, with pagination.
- Add, view, edit, and delete animal records.
- Record animal tag, name, breed, date of birth, status, lactation number, dam, and sire.
- Choose a dam from eligible herd animals or a sire from the registered sire list; parentage can be left unknown.

### Animal profiles

- View an animal's basic information, parents, sire details, and offspring.
- Review recent veterinary and breeding records and, for lactating cows, recent milk production.
- View lactation history, including an in-progress lactation and its production totals.
- Start or end a lactation with a confirmation step.
- Upload up to five animal pictures, set a primary picture, view pictures full-size, and delete pictures.
- Print an animal profile using the browser's print-to-PDF option.
- Lactation details are omitted for calves, heifers, and sold animals.

### Sires

- Search sires by name, breed, bull code, or notes.
- Add, edit, and delete sire records.
- Link sires to animals and view sire details from an animal profile.

### Milk records

- **Production:** record daily milk amounts for lactating cows, review production totals and trends, and delete records.
- **Sales:** record daily milk sold, review monthly sales and sales efficiency, and delete records.
- Production and sales entries include dates and optional notes.

### Finance

- **Overview:** monthly total income, expenses, net profit, owner funding, and farm sales.
- Expense breakdown chart for the top five categories and an income-source chart for the last six months.
- **Transactions:** add money-in, sales, and expense transactions with category, date, description, units, unit cost, and amount.
- Filter transaction history by date range and category, with current-month and last-30-days shortcuts.
- Browse paginated transactions and delete records with confirmation.
- Export the selected date range and category as an Excel-compatible CSV with a carried-forward balance, signed amounts, running balances, and P&L categories.

### Health and breeding

- Record veterinary visits and breeding events, including visit date, veterinarian, reason, animal, and notes.
- Leave the animal unselected for a general farm visit.
- Browse paginated records and delete records when needed.
- Review recent health and breeding history on each animal profile.

### Lactation performance

- Summary counts for improving, stable, and declining cows, plus the total lactating herd.
- Thirty-day combined production chart.
- Cow-by-cow table with lactation number, average, peak and lowest daily production, recent trend, status, and a relative performance bar.
- Trends compare the most recent seven days with the preceding seven days.

### Reports and analytics

- **Farm Summary:** active herd by status, monthly production and milk sold, and sales-to-production efficiency.
- **Production Reports:** daily and monthly production totals, averages, and milk sold comparisons.
- **Health Reports:** visit totals, animals seen, and visits grouped by reason.
- **Financial Reports:** recorded money in, sales, expenses, and net totals by month.
- Financial reports use amounts entered in farm transactions. Milk-sale litres are not converted into revenue.

### Responsive interface and account

- Layouts adapt to smaller screens, with less-used table columns and some herd actions reduced on mobile.
- Forms use in-page dialogs with validation feedback and confirmation prompts for destructive or lifecycle actions.
- Account menu includes profile, password, and appearance settings.

## Moving data from an existing farm database

The `app:import-legacy` command copies records from the configured `legacy` MySQL connection into the application's default database. It preserves record IDs for the imported farm data, so animal-to-sire and other relationships continue to work. The old database is read-only to this command; all writes go to the target database.

### Before importing

1. Back up both databases and test the process on a staging copy first.
2. Create a new, empty target database and deploy the application there. Do not point `DB_*` at the legacy database.
3. Configure the target and legacy database connections in the deployment environment. Use a read-only account for the legacy database, and allow connections from the new application's host if the legacy database is hosted elsewhere:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=NEW_DATABASE_HOST
   DB_PORT=3306
   DB_DATABASE=new-muhoko
   DB_USERNAME=NEW_DATABASE_USER
   DB_PASSWORD=NEW_DATABASE_PASSWORD

   LEGACY_DB_HOST=OLD_DATABASE_HOST
   LEGACY_DB_PORT=3306
   LEGACY_DB_DATABASE=muhoko
   LEGACY_DB_USERNAME=LEGACY_READ_ONLY_USER
   LEGACY_DB_PASSWORD=LEGACY_READ_ONLY_PASSWORD
   ```

4. Review the legacy table and column mappings in [ImportLegacy.php](app/Console/Commands/ImportLegacy.php). The command expects the legacy schema it maps; adjust and test the mapping if your old database differs.
5. Review [AdminUserSeeder.php](database/seeders/AdminUserSeeder.php) before seeding. It currently contains a development password; replace it with a secure production value before creating the destination admin account.

### Import and cut over

Pause writes to the old application immediately before the final import. The importer is a one-time copy, not a live sync, so changes made to the old database after the import will not appear in the new one.

Run these commands from the deployed application. `migrate` and `db:seed` affect the default target database; `app:import-legacy` reads from the separate legacy connection:

```sh
php artisan config:clear
php artisan migrate --force
php artisan db:seed --class=AdminUserSeeder --force
php artisan app:import-legacy
```

Afterward, compare source and target record counts, check the importer’s orphan-record warning, and verify animals, sires, milk, health, lactation, and finance data in the application. Imported transactions are assigned to the destination admin account; user accounts themselves are not copied.

The importer copies animal-picture database records and their file paths, but not the image files. Copy the corresponding files from the old application's public storage to the new application's `storage/app/public` location, preserving their paths, then run:

```sh
php artisan storage:link
```

Keep the old database backed up and unchanged until the new application has been verified. Do not run `app:import-legacy` a second time on the same target: it is not safe to rerun and may fail on duplicate IDs. Do not use `migrate:fresh` on a target containing imported data.
