# Revenue Ingestion and Reconciliation Engine
## Architecture Design Document

**Project:** Vast — Route Ops Platform
**Author:** Neysha Borrero
**Status:** Living document — ADR-anchored
**Last updated:** April 2026

> This is a living architecture reference. The data model and implementation details may
> evolve as development progresses. All major decisions are captured as ADRs — if a
> decision changes, a superseding ADR is added rather than editing the original, preserving
> the reasoning history in the same spirit as the system's own audit trail.

---

## 1. Problem framing

Vast receives nightly revenue files from 200+ location partners. Each file contains daily machine-level performance records. Files get resent, import jobs retry, and multiple locations submit simultaneously. The naive approach — insert on arrival — silently double-counts revenue and corrupts operator dashboards.

The central design constraint is **idempotency**: importing the same file twice must produce the same result as importing it once. Everything else in this design follows from that requirement.

**Constraints given:**
- Stack: Laravel 12, MySQL, Vue 3
- Financial accuracy is non-negotiable — operators make business decisions from this data
- Auditing is a first-class requirement — every record must be traceable
- Scale: 200 locations today, 1,000+ within 12 months

---

## 2. System diagram (C4 — container level)

```
┌──────────────────────────────────────────────────────────┐
│                  Vast Route Ops Platform                  │
│                                                           │
│  ┌─────────────┐   ┌─────────────┐   ┌────────────────┐  │
│  │  Ingestion  │──▶│ Validation  │──▶│    Storage     │  │
│  │  Layer      │   │  Layer      │   │    (MySQL)     │  │
│  │             │   │             │   │                │  │
│  │ POST /api/  │   │ Schema      │   │ locations      │  │
│  │ revenue/    │   │ Type check  │   │ revenue_records│  │
│  │ import      │   │ Hash check  │   │ reconciliation │  │
│  └─────────────┘   └─────────────┘   └───────┬────────┘  │
│                                               │           │
│  ┌────────────────────────────────────┐       │           │
│  │      Reconciliation Module         │◀──────┘           │
│  │      (isolated concern)            │                   │
│  │  GET /api/revenue/reconcile        │                   │
│  └────────────────────────────────────┘                   │
└──────────────────────────────────────────────────────────┘
```

Each layer is a separate concern. The reconciliation module reads from storage but never writes to revenue records directly.

---

## 3. Data model

### Structure tables

Column layout and types only. Keys, indexes, and foreign keys are listed under **Constraints**.

**`locations`** — partner locations referenced by imports.

```sql
id               BIGINT UNSIGNED  PK  AUTO_INCREMENT
location_id      VARCHAR(50)      NOT NULL              -- partner-assigned e.g. "LOC-001"
location_name    VARCHAR(255)     NOT NULL
created_at       TIMESTAMP
updated_at       TIMESTAMP
```

**`import_batches`** — one row per ingestion request (nightly file / API POST body).

```sql
id                 BIGINT UNSIGNED  PK  AUTO_INCREMENT
source_file_hash   VARCHAR(64)      NOT NULL            -- SHA-256 of full request body
status             ENUM('pending','processing','completed','partially_failed','failed') NOT NULL DEFAULT 'pending'
total_rows         INT UNSIGNED     NOT NULL
processed_rows     INT UNSIGNED     NOT NULL DEFAULT 0
error_count        INT UNSIGNED     NOT NULL DEFAULT 0
created_at         TIMESTAMP
updated_at         TIMESTAMP
```

**`import_batch_rows`** — one row per source record for audit, replay, and row-level failure detail.

```sql
id             BIGINT UNSIGNED  PK  AUTO_INCREMENT
batch_id       BIGINT UNSIGNED  NOT NULL                -- → import_batches.id
row_number     INT UNSIGNED     NOT NULL                -- 1-based index within the payload
raw_payload    JSON             NOT NULL                -- verbatim row as received
row_hash       VARCHAR(64)      NOT NULL                -- SHA-256 of canonical row bytes
status         ENUM('processed','failed') NOT NULL
outcome        ENUM('imported','updated','skipped') NULL  -- what was done; NULL when status = 'failed'
error_message  TEXT             NULL
created_at     TIMESTAMP
```

`status` records whether processing succeeded or failed. `outcome` records what was done for successfully processed rows: `imported` (new record), `updated` (existing record with changed data), or `skipped` (exact duplicate). Failed rows have `NULL` outcome because no write occurred. Together these two columns make the import summary counts (`imported`, `updated`, `skipped`, `errors`) fully recoverable from the database without replaying the original request.

**`revenue_records`** — normalized machine-day financial facts (source of truth for totals).

```sql
id               BIGINT UNSIGNED  PK  AUTO_INCREMENT
location_id      VARCHAR(50)      NOT NULL              -- → locations.location_id
machine_id       VARCHAR(50)      NOT NULL
report_date      DATE             NOT NULL
cash_in          DECIMAL(10,2)    NOT NULL
voucher_in       DECIMAL(10,2)    NOT NULL
voucher_out      DECIMAL(10,2)    NOT NULL
net_revenue      DECIMAL(10,2)    NOT NULL
import_hash      VARCHAR(64)      NOT NULL              -- SHA-256 of the record payload
import_batch_id  BIGINT UNSIGNED  NULL                    -- → import_batches.id (which batch last wrote this row)
created_at       TIMESTAMP
updated_at       TIMESTAMP
```

**`reconciliation_results`** — persisted reconciliation output (optional build path; compares imported vs expected).

```sql
id                   BIGINT UNSIGNED  PK  AUTO_INCREMENT
location_id          VARCHAR(50)      NOT NULL
report_date          DATE             NOT NULL
expected_net_revenue DECIMAL(10,2)    NOT NULL
actual_net_revenue   DECIMAL(10,2)    NOT NULL
variance             DECIMAL(10,2)    NOT NULL          -- actual − expected
status               ENUM('matched', 'discrepancy') NOT NULL
reconciled_at        TIMESTAMP
```

### Relationships

| From | To | Cardinality | Notes |
|------|-----|-------------|--------|
| `import_batch_rows.batch_id` | `import_batches.id` | N:1 | Each batch has many row-level audit rows. |
| `revenue_records.import_batch_id` | `import_batches.id` | N:1 optional | Links a normalized fact to the ingestion run that last touched it; nullable if batch metadata is archived. |
| `revenue_records.location_id` | `locations.location_id` | N:1 | Revenue rows belong to one partner location. |

**Domain flow (read order):** `import_batches` → `import_batch_rows` (per-row outcomes) → `revenue_records` (upserted facts). `reconciliation_results` is derived from aggregating `revenue_records` vs expected totals, not from raw import rows directly.

### Constraints

All enforcement lives in **MySQL** (constraints + indexes); application logic complements this for idempotency (see §4).

**Primary keys:** surrogate `id` (`BIGINT UNSIGNED AUTO_INCREMENT`) on every table above.

**Unique constraints**

| Name | Table | Columns | Purpose |
|------|--------|---------|--------|
| `uq_locations_location_id` | `locations` | `(location_id)` | One row per partner location string. |
| `uq_batch_row_number` | `import_batch_rows` | `(batch_id, row_number)` | One slot per row index within a batch. |
| `uq_machine_date` | `revenue_records` | `(location_id, machine_id, report_date)` | **DB idempotency:** at most one financial row per machine per calendar day. |

**Foreign keys**

| Name | From | To | ON DELETE |
|------|------|-----|-----------|
| `fk_batch_rows_batch` | `import_batch_rows.batch_id` | `import_batches.id` | `CASCADE` — drop row audit if batch row is removed (use soft-delete in production if retention requires keeping batches). |
| `fk_revenue_location` | `revenue_records.location_id` | `locations.location_id` | `RESTRICT` — do not delete a location that still has revenue rows (or handle deletes in application code before removal). |
| `fk_revenue_batch` | `revenue_records.import_batch_id` | `import_batches.id` | `SET NULL` — keep financial facts if batch metadata is archived. |

**Indexes (non-unique)**

| Name | Table | Columns | Purpose |
|------|--------|---------|--------|
| `idx_source_file_hash` | `import_batches` | `(source_file_hash)` | Fast lookup by request body hash for duplicate-submission visibility. Not unique — the same payload may be re-imported legitimately after a partial failure. |
| `idx_batch_status_created` | `import_batches` | `(status, created_at)` | Ops: recent batches by state. |
| `idx_batch_rows_batch` | `import_batch_rows` | `(batch_id)` | Look up all rows for a batch. |
| `idx_location_date` | `revenue_records` | `(location_id, report_date)` | Aggregation and dashboard filters. |
| `idx_revenue_batch` | `revenue_records` | `(import_batch_id)` | Trace revenue rows back to a batch. |

**Application-layer pairing (not a DB constraint):** `revenue_records.import_hash` distinguishes **skip** (duplicate payload) vs **update** (same natural key, different amounts). **Financial** idempotency for concurrent imports is still guaranteed by `uq_machine_date` plus duplicate-key handling in code (§4).

### Key design decisions

**Why `DECIMAL` not `FLOAT` for money:** Floating point types cannot represent all decimal values exactly. `DECIMAL(10,2)` stores money values exactly as-is. Using `FLOAT` for financial data is a category error.

**Why `UNIQUE KEY` on `(location_id, machine_id, report_date)`:** This is the database-level idempotency constraint. No application bug, network retry, or race condition can create a duplicate record for the same machine on the same date. The database is the last line of defense and it is unconditional.

**Why `import_hash`:** A SHA-256 hash of the full record payload lets the application distinguish between a true duplicate (same data, skip it) and an update (same key, different data, update it). Without the hash, the only option is to overwrite on conflict, which loses the ability to detect legitimate data changes.

**Why `location_id` as the foreign key instead of the surrogate `id`:** Partners reference their locations by the string identifier (`LOC-001`). Using the surrogate key would require a lookup on every import. Keeping the string identifier as the join key keeps the data self-describing and the import logic simpler.

**Why `import_batches` / `import_batch_rows`:** Financial correctness lives in `revenue_records`, but operators and auditors need a durable trail from each nightly submission → each raw row → outcome (processed vs failed). Batch-level `source_file_hash` supports duplicate-file detection; row-level `raw_payload` and `error_message` support investigations without replaying production traffic. `revenue_records.import_batch_id` ties the normalized fact back to the run that last touched it.

> ### ADR-001 — Schema design: natural key vs surrogate key for idempotency
>
> **Status:** Accepted  
> **Date:** April 2026
>
> **Context:** Revenue records need a unique constraint to enforce idempotency. The question is whether that constraint should be on a surrogate auto-increment key or on the natural business key `(location_id, machine_id, report_date)`.
>
> **Decision:** Use the natural business key `(location_id, machine_id, report_date)` as the unique constraint. The surrogate `id` exists for internal referencing only.
>
> **Alternatives rejected:**
> - Surrogate key only — cannot enforce uniqueness on business identity without additional application logic, which is fragile
> - UUID as PK — adds complexity without benefit at this scale; natural key uniqueness is already deterministic
>
> **Consequences:** The unique constraint is enforced at the database level unconditionally. Application code cannot accidentally bypass it. The trade-off is that `location_id` strings appear in join conditions, which is slightly less efficient than integer joins — acceptable at current scale.

---

## 4. Idempotency strategy

Enforcement happens at two layers — neither alone is sufficient.

**Application layer:** Before any write, compute a SHA-256 hash of the record payload. Compare against the stored `import_hash`:
- Hash absent → insert, count as `imported`
- Hash matches → skip, count as `skipped`
- Hash differs → update, count as `updated`

**Database layer:** The `UNIQUE KEY uq_machine_date` constraint is the unconditional backstop. If two concurrent imports pass the application check simultaneously, the database rejects the second insert. The application catches the duplicate key exception and counts it as `skipped` — not an error.

**Row-level outcome persistence:** Each `import_batch_rows` record stores the `outcome` (`imported`, `updated`, or `skipped`) alongside the `status` (`processed` or `failed`). This means the import summary counts are fully durable — they can be recomputed from the database at any time without replaying the original request.

Every import returns a summary:
```json
{ "imported": 14, "updated": 0, "skipped": 0, "errors": [] }
```

A second import of the same file returns:
```json
{ "imported": 0, "updated": 0, "skipped": 14, "errors": [] }
```

> **ADR-002 — Dual enforcement: DB constraint + application hash comparison**
> **Status:** Accepted
>
> Application-only enforcement has a race condition (TOCTOU) under concurrent imports. DB-only enforcement catches duplicates but cannot distinguish a true duplicate (skip) from a data change (update). Both layers are required. The hash adds negligible computation cost per record and is the only mechanism that makes skip vs update deterministic.

---

## 5. Reconciliation approach

Reconciliation is a separate concern from import. Import validates and stores. Reconciliation compares stored totals against known expected values and surfaces discrepancies.

`ReconciliationService` reads from `revenue_records`, groups by `(location_id, report_date)`, and computes:

```
variance = actual_net_revenue - expected_net_revenue
```

Non-zero variance is a discrepancy: surface it in the reconciliation API response and optionally persist rows to `reconciliation_results`. Expected totals are supplied by a reference source appropriate to the environment (e.g. a seeded table, config, or partner feed)—the design does not depend on any specific fixture file. Concrete test scenarios and sample data live with tests and the README.

> **ADR-003 — Reconciliation as an isolated module**
> **Status:** Accepted
>
> Reconciliation runs on a different cadence than import — once per day across all files, not once per file. Coupling them means reconciliation cannot run until all files arrive, and a reconciliation failure could block a valid import. Keeping them separate means each can fail, retry, and be tested independently.

---

## 6. Error handling and partial failure

If record 15 of 20 fails validation, records 1–14 are committed. The batch does not roll back.

Each record is wrapped in its own database transaction inside a try/catch. Validation failures and duplicate key exceptions are caught per-record, logged with full context, and included in the `errors` array of the response. The caller can correct and resubmit failed records safely — successful records are idempotent.

---

## 7. Scaling path

**Today (200 locations):** Synchronous processing, single MySQL instance, unique constraint handles concurrency. Database indexes on `(location_id, report_date)` support aggregation queries. Stateless API allows horizontal web server scaling.

**At 1,000+ locations:** The import endpoint dispatches to a Laravel Horizon queue rather than processing synchronously. The `RevenueImportService` does not change — only the delivery mechanism does. This is why business logic lives in the service layer, not the controller.

MySQL read replicas handle dashboard and reconciliation query load when needed. These are configuration changes, not architectural ones.

**Deferred:** Sharding by location, event sourcing for full audit history, real-time streaming ingestion. None are warranted at current scale.

---

## 8. Multi-product extensibility

Vast's roadmap includes an AI call center and a retail operating system sharing this financial core. The design supports this without a rewrite because:

- **Service layer owns the contracts.** Other products call services — never database tables directly.
- **No product-specific logic inside the financial core.** Route Ops display logic lives in Route Ops controllers. Services return clean data.
- **Reconciliation is already isolated.** The AI call center or retail OS can query revenue anomalies without touching import logic.

The financial core is a platform. Its boundary is the service interface.

---

## 9. Open questions

- **Auth on the import endpoint** — partners need credentials scoped to their `location_id`; out of scope for this assessment
- **Expected totals source of truth** — seeded from JSON for now; production source TBD
- **Spike detection thresholds** — deferred; reconciliation service designed to accept pluggable detection strategies
- **File format diversity** — partners may send CSV or XML; format adapter layer needed before real onboarding
- **Retention and archival policy** — affects index design at scale; needs a product decision

---

## 10. ADR index

| ID | Decision | Status |
|----|----------|--------|
| ADR-001 | Natural key `(location_id, machine_id, report_date)` as idempotency constraint | Accepted |
| ADR-002 | Dual enforcement: DB unique constraint + application hash comparison | Accepted |
| ADR-003 | Reconciliation as isolated service, not coupled to import pipeline | Accepted |
| ADR-004 | Dashboard as read-only projection from `revenue_records`, not a materialized view | Proposed |
| ADR-005 | Vue frontend served from the same Laravel container via Vite | Proposed |

ADR-004 and ADR-005 cover optional features not yet implemented. Full design proposals in [`docs/optional-features.md`](optional-features.md).

---

*Vast Engineering — Neysha Borrero — Staff Software Engineer candidate submission — April 2026*
