# Optional Features — Design Proposals
## Revenue Ingestion and Reconciliation Engine

**Project:** Vast — Route Ops Platform
**Author:** Neysha Borrero
**Status:** Implemented
**Last updated:** April 2026

> This document covers the three optional items from the technical assignment. The first (reconciliation endpoint) was implemented — its architecture is fully documented in `design.md §5`. This document provides a design proposal for the remaining two: the dashboard endpoint and the Vue frontend.

---

## Status summary

| Optional item | Status |
|---------------|--------|
| `GET /api/revenue/reconcile` | **Implemented** — see `design.md §5` and `ADR-003` |
| `GET /api/revenue/dashboard` | **Implemented** — see §1 below |
| Vue 3 dashboard component | **Implemented** — see §2 below |

---

## 1. Dashboard endpoint — `GET /api/revenue/dashboard`

### Problem framing

Operators need aggregated revenue data to make shift and location decisions. The reconciliation endpoint surfaces discrepancies; the dashboard surfaces actuals. These are different reads against the same `revenue_records` table with different grouping and filtering requirements.

The dashboard query must be fast even as revenue_records grows. The existing index `idx_location_date` on `(location_id, report_date)` was placed specifically to support this read pattern.

### API contract

```
GET /api/revenue/dashboard
GET /api/revenue/dashboard?location_id=LOC-001
GET /api/revenue/dashboard?date_from=2026-03-01&date_to=2026-03-31
GET /api/revenue/dashboard?location_id=LOC-001&date_from=2026-03-01&date_to=2026-03-31
```

All filters are optional and combinable. No filter returns all data across all locations and dates.

**Response shape:**

```json
{
  "filters": {
    "location_id": "LOC-001",
    "date_from": "2026-03-01",
    "date_to": "2026-03-31"
  },
  "summary": {
    "total_cash_in": "14200.00",
    "total_voucher_in": "3100.00",
    "total_voucher_out": "2800.00",
    "total_net_revenue": "14500.00",
    "location_count": 1,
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

HTTP `200` always. Empty `results` when no records match the filter — not a `404`.

### Implementation approach

A `DashboardService` reads from `RevenueRecordRepositoryInterface`, which already exists. No new tables or migrations are required.

```
DashboardController
  └─ DashboardService
       └─ RevenueRecordRepositoryInterface
            └─ revenue_records  (existing table + existing idx_location_date index)
```

The repository needs one new method:

```php
public function getFiltered(
    ?string $locationId,
    ?string $dateFrom,
    ?string $dateTo,
): Collection;
```

The service aggregates the collection and builds the summary. Aggregation at the application layer (not SQL `SUM`) is slightly less efficient but keeps the service layer testable without a database — the same trade-off already made in `ReconciliationService`.

At scale (§7 of `design.md`), the summary `SUM` columns can be pushed into a SQL `GROUP BY` query with `selectRaw`, backed by the existing index. That is a performance optimization, not an architectural change.

> ### ADR-004 — Dashboard as a read-only projection, not a materialized view
>
> **Status:** Accepted
> **Date:** April 2026
>
> **Context:** The dashboard aggregates `revenue_records` on read. An alternative is a materialized view or a `dashboard_snapshots` table updated on each import.
>
> **Decision:** Compute on read from `revenue_records`. Do not add a materialized view or snapshot table yet.
>
> **Alternatives rejected:**
> - Materialized view — MySQL does not support native materialized views; a trigger-maintained summary table adds write-path complexity and a new failure mode on every import
> - Snapshot table updated by `RevenueImportService` — couples import throughput to dashboard freshness; a slow dashboard query would add latency to every import
>
> **Consequences:** Dashboard reads are slightly slower at high data volume. The existing `idx_location_date` index on `(location_id, report_date)` means the query stays fast through tens of millions of rows before an optimization is warranted. Revisit at 10M+ rows if P95 dashboard latency exceeds 500ms.

---

## 2. Vue 3 dashboard frontend

### Problem framing

Operators make shift decisions from a browser, not a terminal. The backend produces correct financial data; this layer makes it readable. The constraint is correctness — displaying wrong numbers in a polished UI is worse than displaying correct numbers in a plain one.

### Component structure

```
App.vue
  └─ DashboardView.vue          (page-level layout, filter state)
       ├─ FilterBar.vue          (location_id select + date range inputs)
       ├─ SummaryCards.vue       (total_net_revenue, record_count, etc.)
       ├─ RevenueTable.vue       (paginated results grid)
       └─ ReconciliationPanel.vue (discrepancies for the current filter, collapsed by default)
```

`DashboardView` owns all filter state and passes it down as props. Child components are stateless — they receive data and emit filter-change events up. This is the standard Vue composition pattern and makes each component independently testable.

### Data flow

```
FilterBar (user changes filter)
  → emits filter:change to DashboardView
  → DashboardView calls GET /api/revenue/dashboard with new params
  → passes response to SummaryCards + RevenueTable
  → (if reconciliation panel is open) calls GET /api/revenue/reconcile with same params
```

Two API calls instead of one is intentional — reconciliation and dashboard are isolated concerns on the backend (ADR-003) and should stay isolated on the frontend. Coupling them into one composite endpoint would violate that boundary.

### State management

No Pinia/Vuex store. `DashboardView` holds `filters`, `dashboardData`, and `loading` as `ref`s via the Composition API. The component tree is shallow enough that prop drilling is not a problem. Introducing a store before it is needed adds indirection without benefit.

### API integration

A thin `api.js` module wraps `fetch` — no Axios unless the project already depends on it. This keeps the bundle small and the dependency count low.

```js
// api.js
export async function fetchDashboard(filters = {}) {
  const params = new URLSearchParams(
    Object.fromEntries(Object.entries(filters).filter(([, v]) => v))
  );
  const res = await fetch(`/api/revenue/dashboard?${params}`);
  if (!res.ok) throw new Error(`Dashboard fetch failed: ${res.status}`);
  return res.json();
}

export async function fetchReconciliation(filters = {}) {
  const params = new URLSearchParams(
    Object.fromEntries(Object.entries(filters).filter(([, v]) => v))
  );
  const res = await fetch(`/api/revenue/reconcile?${params}`);
  if (!res.ok) throw new Error(`Reconciliation fetch failed: ${res.status}`);
  return res.json();
}
```

### Error handling

- Network error or non-200 response → inline error message in the affected panel; rest of the page stays functional
- Empty results → empty state message, not a spinner that never resolves
- Loading state → skeleton placeholders for SummaryCards, disabled filter inputs while a request is in flight

> ### ADR-005 — Vue frontend served from the same Laravel container
>
> **Status:** Accepted
> **Date:** April 2026
>
> **Context:** The Vue app needs to be served somewhere. Options: same Laravel container via Vite + `@vite` blade directive, a separate Node container, or a CDN-deployed SPA.
>
> **Decision:** Serve from the same Laravel container using Laravel's built-in Vite integration. The `docker-compose.yml` already runs a single `app` container; adding a separate frontend service would require CORS configuration, a second port, and a second container to manage.
>
> **Alternatives rejected:**
> - Separate Node container — adds operational complexity (two processes to start, two logs to tail, CORS to configure) for no benefit at this scale
> - CDN-deployed SPA — requires a separate build and deploy pipeline; out of scope for a self-contained assessment submission
>
> **Consequences:** Vite dev server runs inside the container in development. The `npm run build` output is committed to `public/build/` or generated at container startup via the `Dockerfile`. The trade-off is that the container image is slightly larger. Acceptable at current scale.

---

## 3. Implementation order (if time allows)

These are ordered by value delivered per unit of effort:

1. **Dashboard endpoint** — pure backend, no new tables, reuses the existing service/repository pattern. One new controller, one new service, one new repository method. Estimated: half a day.
2. **Vue frontend** — requires Vite integration and component scaffolding. The backend is ready; the frontend is purely additive. Estimated: one day for the core components without styling polish.

The reconciliation endpoint was prioritized first (and completed) because it validates the financial core. Dashboard and frontend are presentation layers — useful, but correctness of the underlying data comes first.

---

## 4. ADR index (this document)

| ID | Decision | Status |
|----|----------|--------|
| ADR-004 | Dashboard as read-only projection from `revenue_records`, not a materialized view | Accepted |
| ADR-005 | Vue frontend served from the same Laravel container via Vite | Accepted |

Full ADR index for the project (including `design.md` ADRs):

| ID | Decision | Status |
|----|----------|--------|
| ADR-001 | Natural key `(location_id, machine_id, report_date)` as idempotency constraint | Accepted |
| ADR-002 | Dual enforcement: DB unique constraint + application hash comparison | Accepted |
| ADR-003 | Reconciliation as isolated service, not coupled to import pipeline | Accepted |
| ADR-004 | Dashboard as read-only projection, not a materialized view | Accepted |
| ADR-005 | Vue frontend served from the same Laravel container via Vite | Accepted |

---

*Vast Engineering — Neysha Borrero — Staff Software Engineer candidate submission — April 2026*
