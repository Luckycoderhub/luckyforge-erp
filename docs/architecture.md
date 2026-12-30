# Application architecture

LuckyForge ERP uses a Laravel modular monolith. Blade renders the workspace on the server. Alpine manages local interactions, and Vite builds the shared JavaScript and Tailwind styles.

```mermaid
flowchart TB
  UI["Browser · Blade + Alpine"] --> R["Web routes"]
  R --> G["Session · demo gate · role and permission checks"]
  G --> C["Domain controllers"]
  C --> S["Business services"]
  C --> M["Eloquent models"]
  S --> M
  M --> DB[("MySQL or SQLite")]
  C --> F["Laravel filesystem"]
  C --> D["PDF documents"]
  S --> E["SMTP delivery"]
```

## From order to invoice

The diagram follows the business records a team uses across modules. The branches show related workflows that staff can initiate independently.

```mermaid
flowchart LR
  P[Purchase order] --> R[Goods receipt] --> I[(Inventory)]
  B[Bill of materials] --> M[Manufacturing order]
  I -->|Components| M
  M -->|Finished goods| I
  S[Sales order] --> D[Delivery note]
  I --> D
  S --> A[Invoice]
  A --> C[Credit note]
  D --> W[Product warranty]
```

## Code map

| Area | Start here |
| --- | --- |
| Endpoints and middleware | [Web routes](../routes/web.php) · [Bootstrap](../bootstrap/app.php) |
| Authorization | [Gates](../app/Providers/AppServiceProvider.php) · [Roles and permissions](../database/seeders/RbacSeeder.php) |
| Business logic | [Services](../app/Services) · [Controllers](../app/Http/Controllers) |
| Data model | [Models](../app/Models) · [Migrations](../database/migrations) |
| Interface | [Blade](../resources/views) · [CSS](../resources/css) · [JavaScript](../resources/js) |
| Regression coverage | [Feature tests](../tests/Feature) |
