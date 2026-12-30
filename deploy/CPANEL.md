# Install Lechox Bricks on lechoxbricks.co.za

Use **lechox-mysql-cpanel.zip** for a fresh database. This package runs on PHP 8.3 with pdo_mysql, MySQL 8.4 or MariaDB 10.11. It contains no previous business records, passwords or public installer. It assumes the document root is /home/lechoxbricks/public_html.

## 1. Prepare cPanel

* In Domains verify the document root, SSL certificate and Force HTTPS Redirect. Confirm the domain's PHP configuration includes pdo_mysql as well as the Terminal PHP.
* In Database Wizard create an empty MySQL or MariaDB database and a dedicated user. Assign all privileges on this database only for setup. Record both full names including prefixes and the user password privately.
* Back up existing files, databases and settings in cPanel. Upload the ZIP to /home/lechoxbricks in File Manager, outside public_html. Do not upload the older PostgreSQL archive.

## 2. Extract privately

Run in cPanel Terminal. Use a new staging folder if lechox-stage already exists.

```bash
cd "$HOME" && mkdir -m 700 lechox-stage && unzip -q lechox-mysql-cpanel.zip -d lechox-stage
ls -la "$HOME/public_html"
ls -ld "$HOME/lechox-private"
```

The last command may say the private directory does not exist. That is expected on a first installation. If it exists, review the prior deployment before moving any files.

## 3. Configure a new database and create the first admin

```bash
cd "$HOME/lechox-stage" && bash lechox-private/bin/install.sh
```

Enter the full database name, database username, database password, administrator email and a new admin password when prompted. Hidden password prompts do not echo text. The installer checks compatibility and refuses a populated database before writing lechox-private/database.php with permissions 0600. The defaults are localhost and port 3306. For a different database host, prefix the bash command with DB_HOST=yourhost DB_PORT=3306.

Wait for **Admin created.** If you make a mistake entering the admin details, run the same installer again. It reuses the private database.php and skips creating an account if one already exists. Keep this folder outside all website roots. You can reduce the database user's privileges to SELECT, INSERT, UPDATE and DELETE after setup.

## 4. Publish after checking for conflicts

Run these checks to identify conflicting files. They make no changes.

```bash
cd "$HOME/lechox-stage"
find public_html -type f | while IFS= read -r file; do
  if [ -e "$HOME/$file" ]; then echo "Existing file: $file"; fi
done
ls -la "$HOME/public_html"
```

For an existing site, first review conflicts, redirects in .htaccess, old office/install.php and any default index.html. Keep backups outside the web root. Do not merge a previous CMS into this site. For a clean document root with no conflicting files, run the following. The commands leave existing files alone.

```bash
cd "$HOME/lechox-stage" && test ! -e "$HOME/lechox-private" && mv lechox-private "$HOME/lechox-private" && cp -Rn public_html/. "$HOME/public_html/"
```

Check https://lechoxbricks.co.za/ and https://lechoxbricks.co.za/office/ in a private window. Verify the portfolio, staff sign-in, empty stock, admin pages and logout. Verify /database.php, /app/schema.sql and /office/install.php are inaccessible. Keep backups of the live database and private configuration.

## Updates

Keep database.php and all backups private. Rebuild locally with python3 bin/package-cpanel.py. Subsequent database changes need a reviewed migration. Never replace live data with a development volume.

### Update the original MySQL installation

Use **lechox-update.zip** for the existing site. The upgrade supports recognized earlier MySQL schemas and the current schema. It sets unique staff usernames from the part before @ in each email, adding a numeric suffix for duplicates. Admins can edit these under Staff accounts. Email sign-in stays the same. It adds village and attendance tables, customer address fields and the production hour. It adds selling_prices.transport_cost with a zero default for historical prices. It creates order_payments for instalments and preserves existing paid invoices. It adds order_pricing for selling prices and transport charges per brick. Older orders default to zero transport. It adds quotations, invoice_supplier and paid_invoices. Check Commercial → Quotations and confirm the supplier details before issuing customer documents. Configure invoice settings as an admin before recording payments. No existing payments are imported. Verify Customers → History and Download PDF on a paid order. Keep the bundled invoice-assets folder in the private app directory. It adds attendance_duties for day-specific roles and pay. Existing attendance keeps its original calculation. Verify Set duties under Attendance after publishing. It creates the video table with three published clips only if the table is missing. Existing video records are preserved. Check Videos and Happy Customers on the homepage and Website → Videos in the admin office. It runs setup without an admin argument and keeps the live database settings.

1. Pause staff entries. Back up the live database, private files and public_html in cPanel. Verify the backups before proceeding. The updater saves replaced files separately, but does not export the database.
2. Verify Terminal has PHP 8.3 with pdo_mysql, sha256sum and unzip. The site database user needs CREATE, ALTER and REFERENCES on the site database in addition to normal application privileges during the upgrade.
3. In File Manager upload lechox-update.zip to the account home, outside public_html. In cPanel Terminal run the following commands.

```bash
cd "$HOME" && stage=$(mktemp -d "$HOME/lechox-update.XXXXXX") &&
unzip -q lechox-update.zip -d "$stage" && bash "$stage/upgrade.sh"
```

4. Type UPDATE only after confirming the backups. Wait for Published and keep the private backup path. If any step fails, stop and review the error. MySQL schema changes can persist even after an error.
5. Restore normal database privileges. Verify the homepage and staff login. Confirm existing orders and stock, then check Employees, Attendance and hourly production before resuming entries. If recovery is necessary, restore the matching pre-update file and database backups while staff entries are paused.
