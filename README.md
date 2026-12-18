# Lechox Bricks

The public website and staff office use PHP 8.3, vanilla CSS and JavaScript. Only the staff office connects to MySQL or MariaDB. Use **public/** as the document root. Serving the repository root could expose configuration files.

## Run locally

Docker Compose uses PHP with PDO MySQL and a private MySQL 8.4 server. On a fresh checkout, create a unique database password once. Keep the local .env private and retain it when restarting.

```sh
test -f .env || (umask 077 && printf 'DB_PASSWORD=%s\n' "$(openssl rand -hex 32)" > .env)
docker compose up -d --build
docker compose exec web php bin/setup.php your-email@example.com
```

The database container generates a random root password. The application uses DB_PASSWORD for its dedicated lechox user. An existing PostgreSQL volume is left separate and is not imported.

Replace the email with the first administrator's address. Enter a unique password at the hidden prompt. Setup creates the schema and adds missing product keys. It creates an administrator only when there are no accounts. Run without an email to initialise or refresh the product list.

Open [the website](http://127.0.0.1:8078/) or [the staff office](http://127.0.0.1:8078/office/). Use Staff accounts to add staff with individual passwords. Only another administrator can reset an account through Staff accounts. Keep a second administrator available.

Stop with `docker compose stop`. Data persists in the mysql_office_records volume. Removing that volume deletes all records.

## Daily workflow

The Compose web service runs the repeatable schema setup before Apache starts. After updating the project, run `docker compose up -d --build`. For installations outside Compose, run `php bin/setup.php` with the schema owner before serving updated code.

| Permission | Supervisor | Manager | Admin |
| --- | --- | --- | --- |
| View stock, orders and yard activity | Yes | Yes | Yes |
| Record production batches and dispatches | Yes | Yes | Yes |
| Set purchasing prices, place orders, cancel outstanding units and correct stock | No | Yes | Yes |
| Create, disable, reactivate and reset staff accounts | No | No | Yes |

1. Enter initial counts with **Adjust finished stock** and the reason “Opening balance”. All quantities are individual bricks or pavers, including paving orders.
2. In **Purchasing**, save cement per bag, crusher per tonne, transport per load, tonnes per load and sand per 10 m³ truck in rand. Use 1 tonne for transport billed per tonne. The default 2% sieving loss leaves 9.8 m³ usable per truck. Usable sand costs the full truck price divided by usable volume. Saving prices creates a new price list.
   In **Production & stock**, enter the batch, production date, units, bags, crusher tonnes and usable sand volume after sieving. Use zero for unused crusher or sand. The latest saved prices apply to new entries including backdated batches. Saved batches keep their price list. Before the first setup, only cement is costed. Unit cost divides unrounded material and transport costs by units produced. Labour and overheads are excluded. All bricks and pavers cure until the production date plus seven calendar days in South African time. Backdated batches follow the same rule. Orders may be placed in advance. Only finished units count toward dispatch and stock corrections.
3. Managers and admins can add or edit names, phone numbers and email addresses under **Commercial → Customers**. Start an order from a customer row or use **Orders & dispatch → Create an order → Choose customer**. Search by name, phone or email, or add a customer in the popup. New contacts entered here are saved when the order is submitted. Existing orders retain the original name. The migration groups legacy orders by exact customer name. Use one order per product. Orders record demand without reserving physical stock.
4. Record each load with its dispatch reference. Partial loads reduce both stock and outstanding units. Cancelling an order closes only its remaining units. Completed dispatches stay in the history. Stock corrections do not undo dispatch records.
5. Review daily totals and stock shortfalls on Overview. Activity records actor, time in South African time, quantities and references. Supervisors see operational history. Managers and admins also see staff administration events.

The public quote links still use email, telephone and WhatsApp. Staff enter confirmed orders manually. There are no payment or payroll records.

## Code and deployment

- Edit product content in `app/products.php`. Keep existing product keys stable for historical records. Run setup after adding a key.
- Edit filenames and captions in `app/photos.php`. Provide matching files in both portfolio folders. Public views live in `views/site`. The site needs no database or JavaScript build step.
- Office routes use `public/office/index.php`, templates in `views/office`, session handling in `app/session.php`, queries in `app/dashboard.php` and permissions and write transactions in `app/operations.php`.
- For cPanel see [deployment instructions](deploy/CPANEL.md). For other hosts use PHP 8.3 with pdo_mysql and MySQL 8.4 or MariaDB 10.11. Set DB_HOST, DB_PORT (default 3306), DB_NAME, DB_USER and DB_PASSWORD for PHP and the setup command.
- Use HTTPS, set SECURE_COOKIES=1, disable directory listings and PHP error display, and keep the database off the public network. The login limiter uses the source IP. Behind a reverse proxy, configure trusted client address handling at the web server. Back up the database and verify restores before using real records.
- For tests run `docker compose -p lechox-check -f compose.test.yaml up -d --build` then `docker compose -p lechox-check -f compose.test.yaml exec -T web sh tests/run.sh`. The test database uses tmpfs and must be empty. Use `docker compose -p lechox-check -f compose.test.yaml down` after testing. Set TEST_IMAGE=mariadb:10.11 to check MariaDB.


## Mixtures

Admins and managers can save named recipes under Mixtures. The example form starts with 25 kg cement, 3 wheelbarrows of sieved sand and 2 buckets of crusher at 20 litres each. Save a separate recipe for changes. Supervisors can select a recipe under Production & stock. Enter cement bags and actual finished units. Mixes are calculated as bags × kg per bag ÷ cement kg per mix.

Saved bag weight, litres per filled wheelbarrow and net kg of crusher per bucket convert the recipe into usable cubic metres and tonnes. Enter missing measurements when prompted. The server recalculates both quantities for costing and stock deductions. Use Manual entry for non-recipe batches. Crusher volume alone does not establish weight. Set purchasing prices to include sand and crusher in unit costs.

## Material inventory

The three balances start at zero. Managers and admins can add opening balances for materials already on hand and make signed corrections with a reason. Use usable sand for corrections. Earlier production is not replayed.

All three roles can receive trucks. Record the delivery reference, number of equal loads and actual quantity per truck (bags, tonnes or raw cubic metres). Check the crusher tonnage against the delivery docket, especially if Purchasing uses 1 tonne for per-tonne billing. Sand defaults to 10 m³ per truck. The configured sieving loss (2% before purchasing setup) is deducted once on receipt.

Saving production deducts the confirmed bags, tonnes and usable m³, even without purchasing prices. Use zero for unused aggregates. The batch, physical stock and material movements commit together only when every balance is sufficient. Backdated entries affect today's physical balances when saved. The movement history shows each change, resulting balance, staff member and reference.

## Selling prices and production margins

Admins and managers set a rand price per brick or paver under **Prices & margins**. Each product uses the most recent effective date on or before its production date. For changes on the same effective date, the last saved price wins. Backdated changes recalculate the affected days. Prices are private to staff with management access.

Overview shows today's estimate. Choose another production date in Prices & margins. Profit per unit is selling price less the total recorded material and crusher delivery cost divided by units produced. Daily profit is the sum of estimated sales value less those costs. Margin is profit divided by estimated sales value, expressed as a percentage. A missing price or incomplete batch cost leaves the affected profit and combined daily margin unavailable. Estimates assume every unit produced sells at list price and exclude labour and overheads. They do not represent payments or actual sales.

## Employees

Admins and managers can add and update employee names, job roles, agreed rates in rand and pay basis under Employees. Choose hour, day, week, month or unit produced. Mark employees inactive when they leave. The directory keeps previous versions with the time and staff account for each change. Supervisors cannot access employee information. Employee records do not grant dashboard access, create payroll or change production margins.

## Job roles

Managers and admins maintain job titles under **Job roles** and assign them from the Employees dropdown. Renaming updates the directory while previous employment versions retain the recorded title. Retiring a role prevents new assignments and keeps existing employees linked. Reactivate it to use it again. These roles are independent of the dashboard permissions in Staff accounts.

## cPanel deployment

See [GitHub Actions deployment](deploy/GITHUB.md) or [manual ZIP installation](deploy/CPANEL.md).
