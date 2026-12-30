![LuckyForge ERP — Manufacturing and operations](docs/hero.svg)

# LuckyForge ERP

**Lucky Manker** · PHP 8.2+ · Laravel 12 · Blade · Alpine.js · Tailwind CSS 4 · Vite

LuckyForge ERP connects the records behind a manufacturing business. A planner can inspect the cost of a cabinet, release a work order, track material consumption, and follow a customer order through dispatch and payment.

[Explore the architecture](docs/architecture.md) &nbsp; / &nbsp; [Deploy on Railway](docs/railway.md) &nbsp; / &nbsp; [View the test suite](tests/Feature)

![Operations dashboard with workload, stock and order summaries](docs/dashboard.png)

## Follow a manufacturing order

| 01 &nbsp; Build the recipe | 02 &nbsp; Run the floor |
| --- | --- |
| [![Approved bill of materials with quantities and cost](docs/bom.png)](docs/bom.png) | [![Manufacturing progress and work orders](docs/production.png)](docs/production.png) |
| Check component quantities, scrap allowances and standard costs before releasing an approved revision. | Compare planned units with accepted output and open a work order to manage its operations. |

### 03 &nbsp; Reconcile the sale

The sales order brings allocated stock, service charges, dispatch records and invoice status together. Open the linked delivery note or invoice to inspect the underlying document.

[![Sales order showing delivered quantities, services and settlement](docs/order.png)](docs/order.png)

*Screenshots captured in Chrome with the local demo seed. All displayed transactions are examples.*

## Workspace

| Team | What they can do |
| --- | --- |
| Sales and CRM | Track leads, schedule activities, allocate stock and manage orders, deliveries and warranties. |
| Purchasing and inventory | Create purchase requests, receive goods, transfer stock between bins and review the stock ledger. |
| Engineering and production | Manage BOM revisions, plan production and advance shop-floor operations. |
| Finance | Review invoices, credit notes, expenses and tax records. |
| People and projects | Organize departments, attendance, payroll, tasks and project milestones. |
| Administration | Assign roles, manage document settings and customize navigation. |

## Run locally

Use PHP 8.2 or later with SQLite, Composer 2, Node.js 22.12+ and npm. Start in an empty directory.

```sh
git clone https://github.com/Luckycoderhub/luckyforge-erp.git
cd luckyforge-erp
php -r "copy('.env.example', '.env'); touch('database/database.sqlite');"
composer install
php artisan key:generate
npm ci
npm run build
php artisan migrate --seed
php artisan serve --host=127.0.0.1
```

Open [the local login page](http://127.0.0.1:8000/login) and select the system administrator demo profile. Demo accounts have shared passwords. Keep this instance on your own machine and use a fresh database. For a blank installation, run `php artisan migrate` followed by `php artisan luckyforge:admin` instead of seeding.

## Architecture

```mermaid
flowchart LR
    A["Blade + Alpine"] --> B["Routes and access checks"]
    B --> C["Domain controllers"]
    C --> D["Application services"]
    D --> E[("Eloquent · SQL")]
    D --> F["PDF and mail"]
```

The [architecture guide](docs/architecture.md) maps the application layers and shows how purchasing, manufacturing and fulfillment share inventory records.

## Verification

```sh
php artisan test
composer audit --locked
npm audit
npm run build
```

PHPUnit uses an in-memory SQLite database. The [Railway guide](docs/railway.md) covers MySQL, persistent uploads, first-admin setup and deployment checks. Never commit an environment file, an application key or a database export.

[![Lucky Manker on GitHub](docs/author.svg)](https://github.com/Luckycoderhub)
