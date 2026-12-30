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

## Interactive demo

[Open the LuckyForge ERP login](https://luckyforge-erp-production.up.railway.app/login) · [Enable the isolated demo on Railway](docs/railway.md#enable-the-recruiter-demo)

The role picker appears only after the operator enables demo login and the isolated data passes verification. Select a card to enter, or expand **Credentials** to copy its public email and password. Use **Switch Role** to compare workspaces and **Exit Demo** to end the session.

The demo uses fictional records from Violet Works, a manufacturer in Pune and Nashik. Start in Production Manager to review batches, follow a cabinet order under Sales Manager, then open Invoices to see settlement status. All demo views are read-only. The public password is `Demo@123` for the accounts below. It grants no staff access.

| Demo profile | Email | First view |
| --- | --- | --- |
| Admin Demo | admin@demo.example | Work orders and all demo reports |
| Production Manager | production@demo.example | Production batches |
| Inventory Clerk | inventory@demo.example | Stock value |
| Purchasing Officer | purchase@demo.example | Supplier orders |
| Sales Manager | sales@demo.example | Customer orders |
| HR Manager | hr@demo.example | Shift attendance |
| Warehouse Manager | warehouse@demo.example | Dispatches |
| Project Manager | projects@demo.example | Project milestones |
| Quality Inspector | quality@demo.example | Warranty claims |
| Sales Representative | rep@demo.example | Sales pipeline |
| Security Guard | security@demo.example | Gate passes |

The preview has its own SQLite accounts and reporting tables. It uses the application's role definitions to limit the available reports. Admin Demo is a separate overview identity. Staff administration, account changes, exports, messages and transactions are unavailable.


## Run locally

Use PHP 8.2 or later with PDO SQLite, Composer 2, Node.js 22.12+ and npm. Start in an empty directory.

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

For the development seed only, sign in at [the local login page](http://127.0.0.1:8000/login) with `admin@enterprise.local` and `password`. Keep the seeded instance on your own machine. For a blank installation, run `php artisan migrate` followed by `php artisan luckyforge:admin` instead of seeding. The public demo uses a separate [setup command](docs/railway.md#enable-the-recruiter-demo).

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
