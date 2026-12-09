# EstoquePro

Sistema de gestão de estoque para pequenos negócios: saber o que tem, o que está
acabando e o que não vende — sem planilha e sem perder dinheiro.

## Problema

Pequenos negócios perdem dinheiro porque não sabem o que está em estoque, o que
está próximo do fim e quais produtos não giram. O EstoquePro centraliza catálogo,
movimentações e alertas em um painel simples.

## Stack

- **API:** Laravel 12 · PHP 8.2 · Laravel Sanctum (tokens)
- **Web:** React 19 + Vite + TypeScript
- **Banco:** MySQL 8
- **Ambiente local:** Docker Compose (MySQL) + `api/` + `web/`

## Como rodar (local)

Pré-requisitos: Docker + Docker Compose, PHP 8.2 + Composer, Node 20+.

### 1. Banco (MySQL 8)

```bash
cp .env.example .env   # opcional: o compose já tem defaults
docker compose up -d db
docker compose ps      # aguarde STATUS "healthy"
```

> A porta padrão do host é **3308** para não conflitar com um MySQL do sistema na
> 3306. Se a 3306 estiver livre, ajuste `DB_PORT` no `.env` da raiz **e** em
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

Verificação:

```bash
curl http://localhost:8000/api/health
# {"status":"ok","db":"ok"}
```

O seed de demonstração roda apenas em `local` com `SEED_DEMO=true` e usa as
credenciais `DEMO_*` de `api/.env` (padrão do exemplo:
`admin@estoquepro.local` / `password` e `operador@estoquepro.local` / `password`).
Para um admin fora do seed: `php artisan user:create-admin`.

### 3. Web (React)

```bash
cd web
cp .env.example .env
npm install
npm run dev
```

Abra http://localhost:5173. A API padrão é `http://localhost:8000/api`
(`VITE_API_URL`).

### 4. Testes e build

A suíte da API roda em **MySQL real** (não SQLite), no banco `estoquepro_test`,
para exercitar `CHECK`, `lockForUpdate` e a colação do banco. O container cria
`estoquepro_test` no primeiro start via `docker/mysql/init/`.

```bash
# primeira vez, ou após alterar docker/mysql/init/ (recria o volume):
# ATENÇÃO: down -v apaga os dados locais
docker compose down -v
docker compose up -d db
docker compose ps   # healthy

cd api && php artisan test
cd web && npm run build
```

Se o banco `estoquepro_test` não existir (volume criado antes do M1.1), recrie o
volume com `docker compose down -v && docker compose up -d db`.

Para validar a concorrência de movimentações (duas conexões reais disputando o
mesmo produto), rode `scripts/stock-concurrency.sh`: ele usa o banco descartável
`estoquepro_concurrency` (não toca em `estoquepro`/`estoquepro_test`), executa 5
iterações e espera 1 sucesso + 1 `SALDO_INSUFICIENTE` + saldo final 3. Logs em
`/tmp/opencode/stock-concurrency-*.log`. Opções: `ITERATIONS=10`, `KEEP_DB=1`.

## Reconciliação de estoque

`products.stock_balance` é um cache do saldo real. O comando compara esse cache
com a soma das movimentações (`entrada` soma, `saida` subtrai) e lista as
divergências:

```bash
cd api
php artisan stock:reconcile        # audita; exit 1 se houver divergência
php artisan stock:reconcile --fix  # corrige o cache; exit 0
```

- Sem divergências: imprime `Nenhuma divergência encontrada.` e sai com `0`.
- Com divergência e sem `--fix`: imprime a tabela (cache, esperado, diferença) e
  sai com `1`.
- Com `--fix`: recalcula `stock_balance` a partir das movimentações, dentro de
  transação, e sai com `0`.

O `--fix` corrige **apenas o cache** (`products.stock_balance`); não cria, apaga
nem altera movimentações. Use quando o saldo exibido divergir do histórico — por
exemplo após intervenção manual no banco ou falha durante uma movimentação. Se a
divergência vier de movimentação faltante/duplicada, ajuste o histórico antes: o
comando não inventa movimentos.

## Dashboard

`GET /api/dashboard` (autenticado, admin ou operador) devolve os indicadores do
estoque:

- `totals.active_products`: total de produtos ativos;
- `totals.stock_value_cents`: soma de `stock_balance * cost_price_cents` dos ativos;
- `totals.below_min_count`: ativos com `stock_balance <= min_stock` — alerta
  calculado na query, sem flag persistida (inclui mínimo 0 com saldo 0);
- `totals.movements_today`: entradas/saídas (quantidade e contagem) do dia no fuso
  `APP_TIMEZONE`;
- `below_min`: produtos ativos em alerta, ordenados pelo maior déficit
  (`min_stock - stock_balance`) e depois por nome;
- `recent_movements`: últimas 10 movimentações (`created_at` desc, `id` desc) com
  produto e usuário.

Produtos inativos ficam fora dos KPIs de ativos e da lista de alertas.

## Relatórios e CSV

Quatro endpoints autenticados (admin e operador):

- `GET /api/reports/stock-position` — posição atual; filtros `q`, `category_id`,
  `include_inactive`;
- `GET /api/reports/movements` — movimentações; obrigatórios `from`/`to`
  (`YYYY-MM-DD`), filtros `product_id`, `type` (`entrada`/`saida`) e `user_id`;
- `GET /api/reports/below-min` — ativos com saldo menor ou igual ao mínimo;
- `GET /api/reports/top-exits` — mais saídas líquidas do mês; `month` (`YYYY-MM`,
  padrão mês atual) e `limit` (1–50, padrão 10).

Os três primeiros são paginados em 20 itens no JSON. Adicione `format=csv` para
baixar o relatório **completo, sem paginação**, como CSV: UTF-8 com BOM
(`EF BB BF`), separador `;`, CRLF, cabeçalho em pt-BR, datas `DD/MM/AAAA HH:MM` no
fuso da aplicação e dinheiro no formato `12,34`. O nome do arquivo vem em
`Content-Disposition` (ex.: `posicao-estoque-2026-12-09.csv`).

Células de texto iniciadas por `=`, `+`, `-` ou `@` recebem um apóstrofo (`'`)
para evitar injeção de fórmula em planilhas; números negativos (ex.: `-2`)
permanecem numéricos. Campos com `;`, aspas ou quebra de linha são escapados
conforme RFC 4180.

## Status

**M6 — relatórios e CSV**: catálogo, movimentações, dashboard e os 4 relatórios
(posição de estoque, movimentações por período, abaixo do mínimo e mais saídas)
com filtros, paginação de 20 e exportação CSV (BOM, `;`, sanitização de fórmula).
UI/UX final e fechamento ficam para M7/M8.

## Especificação

A fonte de verdade do escopo está em [`.specs/`](.specs/):

- [`.specs/project/PROJECT.md`](.specs/project/PROJECT.md)
- [`.specs/project/ROADMAP.md`](.specs/project/ROADMAP.md)
- [`.specs/features/mvp/spec.md`](.specs/features/mvp/spec.md) — RN2.1–RN2.10 com critérios de aceite
- [`.specs/features/mvp/design.md`](.specs/features/mvp/design.md)
- [`.specs/features/mvp/tasks.md`](.specs/features/mvp/tasks.md)

## Deploy

Adiado por decisão de 2026-12-09: por ora, execução local documentada aqui.
