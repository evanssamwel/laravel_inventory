# Laravel Inventory

## What it does

**System name:** Laravel Inventory

**Purpose:** Laravel Inventory is an authenticated web application for small
businesses to keep product and stock records together with purchasing, sales,
customer balances, and financial transactions. It records how receipts and
sales affect inventory, and provides summaries to help users monitor day-to-day
business activity.

### Features

- **Product catalog:** Organize products by category and track available and
  defective stock. Export the product catalog and current stock to CSV.
- **Purchasing and receiving:** Record providers and receipts, add received
  quantities, and finalize receipts to update stock.
- **Sales:** Create sales for clients, add products and transactions, and
  finalize sales. Finalization checks stock availability, deducts sold
  quantities, and updates the client's balance without applying stock changes
  more than once.
- **Financial tracking:** Record income, expenses, client payments, and
  transfers between payment methods. Review balances by payment method.
- **Dashboard and reports:** View pending sales, recent transactions, income
  and expenses, yearly activity, and inventory statistics.
- **Responsive interface:** Use the application on phones, tablets, and
  desktops. Wide tables scroll within their containers on smaller screens.
- **Display preferences:** Switch between light and dark themes; the selection
  is remembered in the current browser.
- **User and account management:** Sign in, manage users, and update account
  details and passwords.

### Typical workflow

1. Add product categories, products, clients, providers, and payment methods.
2. Record a receipt from a provider, add its products, and finalize it to add
   the received quantities to inventory.
3. Create a sale for a client, add products and any related transactions, then
   finalize it to deduct stock and update the client's balance.
4. Record other income, expenses, payments, and payment-method transfers, and
   use the dashboard and reports to review activity.

## Run with Docker

This development setup runs the Laravel 13 app on PHP 8.5 with MariaDB. It uses
Linux host networking and binds the web app to `127.0.0.1:8000` and MariaDB to
`127.0.0.1:3307`.

On a regular Linux Docker installation, start the Docker service first:

```sh
sudo systemctl start docker
```

In this workspace, the host kernel does not provide Docker's bridge and overlay
support. Start Docker with this restricted configuration in a separate terminal:

```sh
sudo dockerd --host=unix:///run/docker-restricted.sock \
  --iptables=false --bridge=none --ip-forward=false --ip-masq=false \
  --storage-driver=vfs
```

Then, from the project directory, set up the app:

```sh
cp -n .env.example .env
export HOST_UID="$(id -u)" HOST_GID="$(id -g)"
alias dc='sudo --preserve-env=HOST_UID,HOST_GID,INVENTORY_DB_PASSWORD,INVENTORY_DB_ROOT_PASSWORD docker -H unix:///run/docker-restricted.sock compose'

dc run --build --rm --no-deps --user www-data app composer install
dc run --rm --no-deps --user www-data app php artisan key:generate
dc up -d
dc exec --user www-data app php artisan migrate
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000). Stop the app with
`dc down`; the MariaDB data volume is preserved.

The database passwords in `compose.yaml` are for local development only. Set
`INVENTORY_DB_PASSWORD` and `INVENTORY_DB_ROOT_PASSWORD` in the environment
before starting Compose if you want to use different values.

## Run tests

The test suite uses an in-memory SQLite database and does not modify the
development MariaDB data:

```sh
dc exec --user www-data app vendor/bin/phpunit --no-coverage
```

## Optional demo data

The demo seeder only runs when the business-data tables are empty. It creates
fictional clients, providers, prices, stock, receipts, sales, payments, and
transfers associated with the first existing user. Products are shared across
accounts in this application. To load the sample data:

```sh
dc exec --user www-data app php artisan db:seed --class=DemoDataSeeder
```

Product names and category tags in the sample are attributed to
[Open Food Facts](https://world.openfoodfacts.org/), retrieved from its staging
API on 2026-12-08. The database is published under the
[Open Database License (ODbL) 1.0](https://opendatacommons.org/licenses/odbl/1.0/);
individual contents are under the
[Database Contents License](https://opendatacommons.org/licenses/dbcl/1.0/).
Open Food Facts data is user-contributed and is not guaranteed to be accurate.
Demo prices, stock quantities, clients, providers, and financial records are
fictional.
