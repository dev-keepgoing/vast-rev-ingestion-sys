# Vast — Revenue Ingestion System

**Candidate:** Neysha Borrero | **Role:** Staff Software Engineer | **Stack:** Laravel 13, MySQL, PHP 8.4

---

## Requirements

**Docker Desktop** — Running this application uses Docker Compose (see **Quick start**). Install [Docker Desktop](https://www.docker.com/products/docker-desktop/) for macOS, Windows, or Linux, launch it so the Docker engine is running, and confirm `docker compose version` works in your terminal before bringing the stack up.

---

## Quick start

```bash
cp .env.example .env
docker compose up --build
```

That's it. On first boot the `app` container generates a Laravel `APP_KEY` into your local `.env` (only if empty), then runs migrations and seeds before starting the HTTP server. Subsequent `docker compose up` runs reuse the same key.

### Fresh start

If you want to wipe the database volume and rebuild from scratch (new migrations, re-seeded data, fresh image):

```bash
docker compose down -v
docker compose up --build
```

`-v` removes the MySQL volume so the database is empty on the next boot.

---

## What to expect at each step

| Step | What proves it worked |
|------|----------------------|
| `docker compose up --build` | `app` container logs `Application key set successfully` (first boot only), then `INFO Running migrations`, then `[INFO] Serving on http://0.0.0.0:8000` |
| Seeding | `LocationSeeder` creates 5 partner locations; `ExpectedTotalsSeeder` loads 10 expected totals — no revenue data yet |
| POST /api/revenue/import | Returns `{"imported":14,"updated":0,"skipped":0,"errors":[]}` on first call |
| POST /api/revenue/import (again) | Returns `{"imported":0,"updated":0,"skipped":14,"errors":[]}` — same 14 rows, no duplicates |
| GET /api/revenue/reconcile | Returns 10 results; `LOC-002 / 2026-03-01` has `"status":"discrepancy"` and `"variance":"-79.00"` |
| GET /api/revenue/dashboard | Returns summary + results array for the imported records; empty before first import |
| Browser → `http://localhost:8000` | Vue dashboard loads — filter by location/date, view summary cards and revenue table, expand reconciliation panel |

---

## Running the tests

```bash
# Inside the container:
docker compose exec app php artisan test

```

Expected output: **21 tests, 60 assertions, 0 failures.**

---

## API overview

### `POST /api/revenue/import`

```bash
curl -s -X POST http://localhost:8000/api/revenue/import \
  -H "Content-Type: application/json" \
  -d @data/sample_import.json | jq .
```

Response (first import):
```json
{ "imported": 14, "updated": 0, "skipped": 0, "errors": [] }
```

Response (second import of the same data):
```json
{ "imported": 0, "updated": 0, "skipped": 14, "errors": [] }
```

Per-record validation errors land in `errors[]` with field-specific messages. The HTTP status is always `200` on partial failure — the caller needs the counts for the successful records.

### `GET /api/revenue/reconcile`

```bash
curl -s "http://localhost:8000/api/revenue/reconcile" | jq .
curl -s "http://localhost:8000/api/revenue/reconcile?location_id=LOC-002&date=2026-03-01" | jq .
```

Response shape:
```json
{
  "results": [
    {
      "location_id": "LOC-002",
      "report_date": "2026-03-01",
      "expected_net_revenue": "3100.00",
      "actual_net_revenue": "3021.00",
      "variance": "-79.00",
      "status": "discrepancy"
    }
  ],
  "summary": { "total": 1, "matched": 0, "discrepancies": 1 }
}
```

HTTP `200` even when discrepancies exist — discrepancy is a business state, not an HTTP error.

### `GET /api/revenue/dashboard`

```bash
curl -s "http://localhost:8000/api/revenue/dashboard" | jq .
curl -s "http://localhost:8000/api/revenue/dashboard?location_id=LOC-001" | jq .
curl -s "http://localhost:8000/api/revenue/dashboard?date_from=2026-03-01&date_to=2026-03-31" | jq .
```

Response shape:
```json
{
  "filters": { "date_from": "2026-03-01", "date_to": "2026-03-31" },
  "summary": {
    "total_cash_in": "14200.00",
    "total_voucher_in": "3100.00",
    "total_voucher_out": "2800.00",
    "total_net_revenue": "14500.00",
    "location_count": 5,
    "record_count": 14
  },
  "results": [
    {
      "location_id": "LOC-001",
      "location_name": "Lucky's Tavern",
      "report_date": "2026-03-01",
      "cash_in": "1200.00",
      "voucher_in": "250.00",
      "voucher_out": "200.00",
      "net_revenue": "1250.00"
    }
  ]
}
```

HTTP `200` always. Empty `results` array when no records match — not a `404`.

### Vue dashboard (browser)

Open `http://localhost:8000` in a browser. The dashboard lets you filter by location and date range, shows summary cards and a revenue table, and has a collapsible reconciliation panel with the discrepancy list.

---

## Inspecting the database

The MySQL container exposes port `3306` on the host, using the credentials from `.env` (see `.env.example`). You can connect from the host or from inside the container to inspect the results of the tests, the seeders, or a live import.

**Defaults from `.env.example`:**

| Variable | Value |
|---|---|
| `DB_HOST` | `db` (inside Docker) / `127.0.0.1` (from host) |
| `DB_PORT` | `3306` |
| `DB_DATABASE` | `vast_revenue` |
| `DB_USERNAME` | `vast` |
| `DB_PASSWORD` | `secret` |

**From the host** (any MySQL client — `mysql` CLI, TablePlus, DBeaver, Sequel Ace):

```bash
mysql -h 127.0.0.1 -P 3306 -u vast -psecret vast_revenue
```

**From inside the `db` container** (no local client needed):

```bash
docker compose exec db mysql -u vast -psecret vast_revenue
```

**Useful queries once connected:**

```sql
SELECT COUNT(*) FROM revenue_records;                 -- 14 after one import, still 14 after a duplicate import
SELECT * FROM import_batches ORDER BY id DESC LIMIT 5;
SELECT outcome, COUNT(*) FROM import_batch_rows GROUP BY outcome;
SELECT * FROM reconciliation_results WHERE status = 'discrepancy';
```

> The test suite uses a separate in-memory SQLite connection, so the MySQL database reflects only seeded data and live API calls — not rows created by `php artisan test`.

---

## Design doc and ADRs

`docs/design.md` contains the full architecture document including the ADRs that govern this codebase:

- **ADR-001** — Natural business key `(location_id, machine_id, report_date)` as the idempotency constraint
- **ADR-002** — Dual enforcement: DB unique constraint + application hash comparison
- **ADR-003** — Reconciliation as an isolated service, not coupled to import

`docs/optional-features.md` covers all three optional items and their ADRs (ADR-004, ADR-005).

---

## Key design decisions and trade-offs

**Idempotency is enforced at two layers, not one.** The DB unique constraint `uq_machine_date` is the unconditional backstop — no application bug or race condition can create a duplicate. The application-layer SHA-256 hash distinguishes *skip* (same data) from *update* (same key, different data). Without the hash, updating a record looks identical to skipping it.

**Row-level outcome is persisted.** Each `import_batch_rows` row stores an `outcome` (`imported`, `updated`, `skipped`) separate from `status` (`processed`, `failed`). This makes the summary counts durable — auditors can reconstruct what happened to any record without replaying the original request.

**Per-record transactions, not a batch transaction.** If record 15 of 20 fails, records 1–14 stay committed. Partners correct the one bad record and resubmit — they don't resubmit everything. This is the correct behavior for financial data from external partners.

**`source_file_hash` on `import_batches` is an index, not a UNIQUE constraint.** The original design specified a unique constraint here, but that would prevent a second import of the same payload from running at all. Record-level idempotency lives in `uq_machine_date`. The batch hash is stored for operational visibility (you can query "has this file been submitted before?") without blocking re-submission.

**`DECIMAL(10,2)` for all money.** `FLOAT` introduces silent rounding errors that compound and are nearly impossible to audit in financial data.

**`ReconciliationService` is completely isolated from `RevenueImportService`.** These run at different cadences. A reconciliation failure must not block a valid import. Other products (AI call center, retail OS) can query reconciliation results without touching import logic.

---

## What I would improve with more time

1. **Auth** — partners need credentials scoped to their `location_id`. Currently the endpoint is unauthenticated.
2. **Async import via queue** — at 1,000+ locations, synchronous processing won't hold. The service layer is already queue-ready (no HTTP dependencies); only the delivery mechanism changes.
3. **Expected totals management API** — the `expected_totals` table is seeded from JSON at startup. A production system would expose a partner-facing configuration API to update expected totals without redeploying.
4. **Spike detection** — the reconciliation service is designed to accept pluggable detection strategies; threshold logic was deferred.
5. **File format adapters** — partners may send CSV or XML. A format adapter layer is needed before real onboarding.
6. **Dashboard SQL aggregation** — the dashboard currently sums in PHP after fetching all rows. At high volume, push the `SUM`/`GROUP BY` into a single SQL query backed by the existing `idx_location_date` index.

---

## AI usage

**What Claude Code scaffolded:** The initial Laravel project structure, all five migration stubs, model skeletons, and boilerplate for the repository pattern. The `docker-compose.yml` and `Dockerfile`. The test file structure.

**What was hand-written and owned:** Every architectural decision in `docs/design.md`, including the three ADRs. The idempotency logic in `RevenueImportService` — specifically the hash field order (a contract, not an implementation detail), the `UniqueConstraintViolationException` catch replacing the MySQL-only 1062 check, and the decision to remove `UNIQUE` from `source_file_hash` when I found it blocked re-import. The `whereDate` fix in the repository when SQLite stored dates as `Y-m-d H:i:s` and plain `where` stopped matching. The reconciliation variance formula and isolation rationale. The test assertions that go beyond HTTP status to verify database state.

**The pattern:** AI moved fast through boilerplate. Every place it produced something that didn't fit the actual constraint — financial idempotency, cross-DB compatibility, the batch hash uniqueness conflict — I diagnosed it and made the call. That's the workflow.
