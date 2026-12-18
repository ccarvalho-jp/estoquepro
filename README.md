# EstoquePro

Inventory management system for small businesses: know what you have, what's
running out, and what doesn't sell — no spreadsheets, no lost money.

## Problem

Small businesses lose money because they don't know what's in stock, what's
about to run out, and which products don't move. Outdated spreadsheets hide
stockouts, excess, and tied-up capital.

## Audience and proposal

| Actor | What they do |
|---|---|
| **Administrator** | Manages users, catalog, prices, alerts, and reports. |
| **Operator (stock clerk)** | Records stock in/out and views inventory, dashboard, and reports; cannot change prices or manage users. |

EstoquePro records every stock in/out as an immutable fact, keeps the balance
consistent, and turns the history into actionable alerts and reports.

## Stack

- **API:** Laravel 12 · PHP 8.2 · Laravel Sanctum (tokens)
- **Web:** React 19 · Vite · TypeScript
- **Database:** MySQL 8
- **Local environment:** Docker Compose (MySQL) + `api/` + `web/`
- **Architecture:** monorepo, stateless API + SPA

## Screenshots

Real screenshots of the authenticated app after the "Balcão em Ordem" ("Counter
in Order") redesign, at desktop (1440×900) and mobile (390×844) viewports with
official demo data.

### Desktop

| Dashboard | Products |
|---|---|
| <img src="docs/screenshots/dashboard.png" width="420" alt="Dashboard with KPIs and alerts"> | <img src="docs/screenshots/produtos.png" width="420" alt="Product list with search and pagination"> |
| **Movements** | **Reports** |
| <img src="docs/screenshots/movimentacoes.png" width="420" alt="Movement history and reversal"> | <img src="docs/screenshots/relatorios.png" width="420" alt="Reports with filters and CSV"> |
| **Users (admin)** | **Login** |
| <img src="docs/screenshots/usuarios.png" width="420" alt="User management"> | <img src="docs/screenshots/login.png" width="420" alt="Login screen"> |

### Mobile

| Dashboard | Products | Movements |
|---|---|---|
| <img src="docs/screenshots/dashboard-mobile.png" width="220" alt="Mobile dashboard"> | <img src="docs/screenshots/produtos-mobile.png" width="220" alt="Products as cards on mobile"> | <img src="docs/screenshots/movimentacoes-mobile.png" width="220" alt="Movements on mobile"> |
| **Reports** | **Users** | **Navigation** |
| <img src="docs/screenshots/relatorios-mobile.png" width="220" alt="Reports on mobile"> | <img src="docs/screenshots/usuarios-mobile.png" width="220" alt="Users on mobile"> | <img src="docs/screenshots/nav-mobile.png" width="220" alt="Mobile side menu"> |

### Product actions and form

| Product actions | Product form |
|---|---|
| <img src="docs/screenshots/acoes-produto.png" width="420" alt="Product actions: edit, delete, deactivate"> | <img src="docs/screenshots/produto-form.png" width="420" alt="Product form with margin"> |

## Usability

The redesign follows the **"Balcão em Ordem"** direction: an operational, dense,
scannable app with **one primary action per screen**, work language (balance,
restock, reverse), and **copper as the threshold signature color** (minimums and
deficits). The dashboard opens by answering *healthy? → what changed? → what to
do?*.

The full report — heuristic evaluation (Nielsen), click-paths for critical
flows, accessibility (WCAG 2.2 AA), responsiveness, states, and honest
limitations — is in [`docs/USABILIDADE.md`](docs/USABILIDADE.md).

## MVP features

- **Authentication and roles:** login/logout/me with Sanctum token; admin and
  operator; write routes protected in the back end and the UI.
- **Catalog:** CRUD for categories, suppliers, and products; unique normalized
  SKU; prices in cents; below-cost margin with recorded confirmation; deletion
  only when there are no movements, deactivation preserving history.
- **Movements:** stock in/out with balance validation and transactional lock;
  mandatory reason for stock out; immutable history; full reversal via inverse
  movement; inactive products receive no new movements but allow reversals.
- **Alerts and dashboard:** active products with balance `<=` minimum (including
  zero minimum), ordered by deficit; KPIs for active products, inventory value,
  alerts, and today's movements; latest 10 movements.
- **Reports and CSV:** stock position, movements by period, below-minimum, and
  top stock-outs of the month; JSON paginated by 20 and full CSV with the same
  filters.
- **Users:** admin-only management, no deletion/deactivation in the MVP.

## Running from scratch

Prerequisites: Docker + Docker Compose, PHP 8.2 + Composer, Node 20+.

### 1. Database (MySQL 8)

```bash
cp .env.example .env   # optional: compose already has defaults
docker compose up -d db
docker compose ps      # wait for STATUS "healthy"
```

> The default host port is **3308** to avoid conflicting with a system MySQL on
> 3306. If 3306 is free, adjust `DB_PORT` in the root `.env` **and** in
> `api/.env`.

### 2. API (Laravel)

```bash
cd api
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Check:

```bash
curl http://localhost:8000/api/health
# {"status":"ok","db":"ok"}
```

### 3. Web (React)

```bash
cd web
cp .env.example .env
npm install
npm run dev
```

Open http://localhost:5173. The default API is `http://localhost:8000/api`
(`VITE_API_URL`).

### Demo credentials

The seed only runs in `local` with `SEED_DEMO=true` (the `.env.example` default):

- Admin: `admin@estoquepro.local` / `password`
- Operator: `operador@estoquepro.local` / `password`

For an admin outside the seed: `php artisan user:create-admin`.

## Tests and verification

The API suite runs on **real MySQL** (not SQLite), in the `estoquepro_test`
database, to exercise `CHECK`, `lockForUpdate`, and database collation. The
container creates `estoquepro_test` on first start via `docker/mysql/init/`.

```bash
# first time, or after changing docker/mysql/init/ (recreates the volume):
# WARNING: down -v deletes local data
docker compose down -v
docker compose up -d db
docker compose ps   # healthy

cd api && php artisan test   # 129 tests / 681 assertions
cd api && php artisan stock:reconcile
cd web && npm run build
cd web && npm run lint
```

Real concurrency (two connections competing for the same product):

```bash
scripts/stock-concurrency.sh   # 5 iterations; expects 1 success + 1 SALDO_INSUFICIENTE
```

The harness uses the disposable `estoquepro_concurrency` database and does not
touch `estoquepro`/`estoquepro_test`. Options: `ITERATIONS=10`, `KEEP_DB=1`.

## Security

- Login **rate limit** of 5 attempts per 15 minutes per email + IP; beyond that,
  responds `429` with `Retry-After`.
- Responses with `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, and
  `Referrer-Policy: no-referrer`; HSTS over HTTPS.
- CSV with RFC 4180 escaping and formula sanitization on text only.
- `composer audit` with no advisories; `.env`/`vendor`/`node_modules` outside Git.
- Pending product decisions: Sanctum token expiration and the "last admin"
  guard (unchanged in the hardening).

## Stock reconciliation

`products.stock_balance` is a cache of the real balance. The command compares
that cache with the sum of movements (`entrada` adds, `saida` subtracts):

```bash
cd api
php artisan stock:reconcile        # audits; exit 1 if there is a divergence
php artisan stock:reconcile --fix  # fixes the cache; exit 0
```

`--fix` corrects **only the cache**, in a locked transaction; it does not create,
delete, or change movements. If the divergence comes from a missing/duplicated
movement, fix the history first: the command does not invent movements.

## Reports and safe CSV

Four authenticated endpoints (admin and operator):

- `GET /api/reports/stock-position` — current position; filters `q`,
  `category_id`, `include_inactive`.
- `GET /api/reports/movements` — movements; `from`/`to` required
  (`YYYY-MM-DD`), filters `product_id`, `type`, and `user_id`.
- `GET /api/reports/below-min` — active products with balance less than or equal
  to the minimum.
- `GET /api/reports/top-exits` — top net stock-outs of the month; `month`
  (`YYYY-MM`, defaults to current) and `limit` (1–50, default 10).

The first three are paginated by 20 in JSON. `format=csv` downloads the
**complete, unpaginated** report with the same filters: UTF-8 with BOM
(`EF BB BF`), `;` separator, CRLF, pt-BR header, dates `DD/MM/YYYY HH:MM` in the
application timezone, and money as `12,34`. The file name comes in
`Content-Disposition` (e.g. `posicao-estoque-2026-12-09.csv`).

Text cells starting with `=`, `+`, `-`, or `@` get an apostrophe (`'`) to avoid
spreadsheet formula injection; negative numbers (e.g. `-2`) stay numeric. Fields
with `;`, quotes, or line breaks follow RFC 4180. The CSV is streamed in chunks
of 500 rows, with eager loading per chunk.

## Architecture and decisions

- **Monorepo:** `api/` (Laravel) and `web/` (React); the API is the contract
  boundary.
- **Balance:** `SUM(movements)` is the source of truth;
  `products.stock_balance` is a cache updated in the same transaction with
  `lockForUpdate`. `stock:reconcile` audits and fixes the cache.
- **Immutability:** movements have no update/delete; corrections only via full
  reversal referencing the original (unique `reversal_of_id`). The model blocks
  `updating`/`deleting`.
- **Money in cents:** integers in the database/API; conversion to R$ only at the
  edge.
- **Timezone:** `APP_TIMEZONE=America/Fortaleza` for display/period;
  `DB_TIMEZONE=-03:00` on the connection so `TIMESTAMP` stores UTC internally.
- **CSV:** BOM, `;`, CRLF, RFC 4180 escaping, and formula sanitization on text
  only.
- **Tests:** suite on real MySQL, with smoke tests for `CHECK`, concurrency,
  reconciliation, and authorization/security edges.
- **Hardening:** login throttle, defensive headers, seeders via `config()` with
  a `local` guard, search with literal wildcards, and streaming CSV.

## Limitations and next steps

- **Public deploy:** web at https://estoquepro-web.vercel.app · API at https://api-production-0bc46381.up.railway.app (Railway + managed MySQL). Demo login: `admin@estoquepro.local` / `password` (admin) and `operador@estoquepro.local` / `password` (operator).
- No email/WhatsApp/external notifications; no barcode reader.
- Single warehouse/store; no transfers between warehouses.
- No partial reversal, full price history, or user deletion/deactivation.
- No automatic token expiration and no "last admin" lock (pending product
  decisions).
- Possible next steps: deploy (API + SPA + managed MySQL), CI, multiple
  warehouses, and notifications.

## Specification

The source of truth for scope is in [`.specs/`](.specs/):

- [`.specs/project/PROJECT.md`](.specs/project/PROJECT.md)
- [`.specs/project/ROADMAP.md`](.specs/project/ROADMAP.md)
- [`.specs/features/mvp/spec.md`](.specs/features/mvp/spec.md) — RN2.1–RN2.10 with acceptance criteria
- [`.specs/features/mvp/design.md`](.specs/features/mvp/design.md)
- [`.specs/features/mvp/tasks.md`](.specs/features/mvp/tasks.md)

## Status

**M8 — done (2026-12-09).** Functional MVP with authentication/roles, catalog,
auditable movements, alerts/dashboard, four reports with safe CSV, user
management, and documentation.
**Post-M8:** API hardening (throttle, headers, streaming CSV, isolated seeders)
with 129 tests/681 assertions.
**"Balcão em Ordem" redesign (2026-12-10):** operational shell, mobile navigation
with drawer, inventory hierarchy, and revised microcopy; real authenticated
screenshots at 1440/768/390. Public deploy live (web + API — see links under
Limitations).
