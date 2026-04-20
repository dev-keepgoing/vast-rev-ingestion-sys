# Revenue Ingestion and Reconciliation Engine

**Candidate:** Neysha Borrero
**Role:** Staff Software Engineer
**Company:** Vast — Route Ops Platform

A revenue ingestion and reconciliation engine built with Laravel, MySQL, and Vue 3.

---

## Repository layout

```
revenue_ingestion_system/
├── app/                          Laravel application
│   ├── app/
│   │   ├── Enums/                PHP BackedEnums for status and outcome columns
│   │   ├── Exceptions/           Domain exception classes
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── ReconciliationController.php
│   │   │   │   └── RevenueController.php
│   │   │   └── Requests/         Form request validation classes
│   │   ├── Models/
│   │   │   ├── ExpectedTotal.php
│   │   │   ├── ImportBatch.php
│   │   │   ├── ImportBatchRow.php
│   │   │   ├── Location.php
│   │   │   ├── ReconciliationResult.php
│   │   │   └── RevenueRecord.php
│   │   ├── Providers/
│   │   │   └── AppServiceProvider.php   Repository interface bindings
│   │   ├── Repositories/
│   │   │   ├── Contracts/               Repository interfaces
│   │   │   ├── ExpectedTotalRepository.php
│   │   │   ├── ImportBatchRepository.php
│   │   │   ├── LocationRepository.php
│   │   │   └── RevenueRecordRepository.php
│   │   ├── Services/
│   │   │   ├── DashboardService.php
│   │   │   ├── ReconciliationService.php
│   │   │   └── RevenueImportService.php
│   │   └── ValueObjects/
│   │       └── ImportResult.php
│   ├── data/
│   │   ├── expected_totals.json  Reconciliation reference data (used by ExpectedTotalsSeeder)
│   │   ├── locations.json        Partner location master data (used by LocationSeeder)
│   │   └── sample_import.json   Sample revenue payload for POST /api/revenue/import
│   ├── database/
│   │   ├── migrations/           One migration per table + the outcome column addition
│   │   └── seeders/
│   │       ├── DatabaseSeeder.php
│   │       ├── ExpectedTotalsSeeder.php
│   │       └── LocationSeeder.php
│   ├── resources/
│   │   ├── css/
│   │   │   └── app.css
│   │   ├── js/
│   │   │   ├── api.js            Fetch wrappers for dashboard and reconciliation APIs
│   │   │   ├── app.js            Vue app entry point
│   │   │   ├── App.vue
│   │   │   └── components/
│   │   │       ├── DashboardView.vue
│   │   │       ├── FilterBar.vue
│   │   │       ├── ReconciliationPanel.vue
│   │   │       ├── RevenueTable.vue
│   │   │       └── SummaryCards.vue
│   │   └── views/
│   │       └── dashboard.blade.php   SPA shell served at /
│   ├── routes/
│   │   ├── api.php               API routes (import, reconcile, dashboard)
│   │   └── web.php               Web route (serves the Vue SPA)
│   ├── tests/
│   │   ├── Feature/
│   │   │   ├── IdempotencyTest.php
│   │   │   ├── PartialFailureTest.php
│   │   │   └── ReconciliationTest.php
│   │   └── Unit/
│   │       ├── ReconciliationServiceTest.php
│   │       └── RevenueImportServiceTest.php
│   ├── Dockerfile
│   ├── docker-compose.yml
│   ├── README.md                 Setup, API reference, and curl examples
│   └── vite.config.js
├── docs/
│   ├── design.md                 Architecture document and ADR-001 – ADR-003
│   └── optional-features.md     Dashboard endpoint, Vue frontend — ADR-004, ADR-005
└── Technical Assignment.md      Original assessment brief
```

---

For setup instructions, API reference, and curl examples see [app/README.md](app/README.md).
For architecture decisions see [docs/design.md](docs/design.md).
