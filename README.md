# EstoquePro

Sistema de gestão de estoque para pequenos negócios: saber o que tem, o que está
acabando e o que não vende — sem planilha e sem perder dinheiro.

## Problema

Pequenos negócios perdem dinheiro porque não sabem o que está em estoque, o que
está próximo do fim e quais produtos não giram. Planilhas desatualizadas escondem
ruptura, excesso e capital parado.

## Público e proposta

| Ator | O que faz |
|---|---|
| **Administrador** | Gerencia usuários, catálogo, preços, alertas e relatórios. |
| **Operador (estoquista)** | Registra entradas/saídas e consulta estoque, dashboard e relatórios; não altera preços nem gerencia usuários. |

O EstoquePro registra cada entrada/saída como um fato imutável, mantém o saldo
consistente e transforma o histórico em alertas e relatórios acionáveis.

## Stack

- **API:** Laravel 12 · PHP 8.2 · Laravel Sanctum (tokens)
- **Web:** React 19 · Vite · TypeScript
- **Banco:** MySQL 8
- **Ambiente local:** Docker Compose (MySQL) + `api/` + `web/`
- **Arquitetura:** monorepo, API stateless + SPA

## Screenshots

Capturas reais do app autenticado após o redesign “Balcão em Ordem”, em viewport
(1440×900 desktop, 390×844 mobile) com dados da demo oficial.

### Desktop

| Dashboard | Produtos |
|---|---|
| <img src="docs/screenshots/dashboard.png" width="420" alt="Dashboard com KPIs e alertas"> | <img src="docs/screenshots/produtos.png" width="420" alt="Lista de produtos com busca e paginação"> |
| **Movimentações** | **Relatórios** |
| <img src="docs/screenshots/movimentacoes.png" width="420" alt="Histórico de movimentações e estorno"> | <img src="docs/screenshots/relatorios.png" width="420" alt="Relatórios com filtros e CSV"> |
| **Usuários (admin)** | **Login** |
| <img src="docs/screenshots/usuarios.png" width="420" alt="Gestão de usuários"> | <img src="docs/screenshots/login.png" width="420" alt="Tela de login"> |

### Mobile

| Dashboard | Produtos | Movimentações |
|---|---|---|
| <img src="docs/screenshots/dashboard-mobile.png" width="220" alt="Dashboard mobile"> | <img src="docs/screenshots/produtos-mobile.png" width="220" alt="Produtos em cards no mobile"> | <img src="docs/screenshots/movimentacoes-mobile.png" width="220" alt="Movimentações no mobile"> |
| **Relatórios** | **Usuários** | **Navegação** |
| <img src="docs/screenshots/relatorios-mobile.png" width="220" alt="Relatórios no mobile"> | <img src="docs/screenshots/usuarios-mobile.png" width="220" alt="Usuários no mobile"> | <img src="docs/screenshots/nav-mobile.png" width="220" alt="Menu lateral mobile"> |

### Ações e formulário de produto

| Ações de produto | Formulário de produto |
|---|---|
| <img src="docs/screenshots/acoes-produto.png" width="420" alt="Ações de produto: editar, excluir, inativar"> | <img src="docs/screenshots/produto-form.png" width="420" alt="Formulário de produto com margem"> |

## Usabilidade

O redesign segue a direção **“Balcão em Ordem”**: app operacional, denso e escaneável,
com **uma ação primária por tela**, linguagem de trabalho (saldo, repor, estornar) e
**cobre como assinatura de limiar** (mínimos e déficit). O painel abre respondendo
*saudável? → o que mudou? → o que fazer?*.

O relatório completo — avaliação heurística (Nielsen), click-path dos fluxos críticos,
acessibilidade (WCAG 2.2 AA), responsividade, estados e limitações honestas — está em
[`docs/USABILIDADE.md`](docs/USABILIDADE.md).

## Funcionalidades do MVP

- **Autenticação e papéis:** login/logout/me com token Sanctum; admin e operador;
  rotas de escrita protegidas no backend e na UI.
- **Catálogo:** CRUD de categorias, fornecedores e produtos; SKU único normalizado;
  preços em centavos; margem abaixo do custo com confirmação registrada;
  exclusão apenas sem movimentações, inativação preservando histórico.
- **Movimentações:** entrada e saída com validação de saldo e lock transacional;
  motivo obrigatório em saída; histórico imutável; estorno integral por movimento
  inverso; produto inativo não recebe movimento novo, mas permite estorno.
- **Alertas e dashboard:** produtos ativos com saldo `<=` mínimo (inclusive mínimo
  zero), ordenados por déficit; KPIs de ativos, valor de estoque, alertas e
  movimentos do dia; últimos 10 movimentos.
- **Relatórios e CSV:** posição de estoque, movimentações por período, abaixo do
  mínimo e mais saídas do mês; JSON paginado em 20 e CSV completo com os mesmos
  filtros.
- **Usuários:** gestão exclusiva do admin, sem exclusão/inativação no MVP.

## Como rodar do zero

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

### 3. Web (React)

```bash
cd web
cp .env.example .env
npm install
npm run dev
```

Abra http://localhost:5173. A API padrão é `http://localhost:8000/api`
(`VITE_API_URL`).

### Credenciais de demonstração

O seed só roda em `local` com `SEED_DEMO=true` (padrão do `.env.example`):

- Admin: `admin@estoquepro.local` / `password`
- Operador: `operador@estoquepro.local` / `password`

Para um admin fora do seed: `php artisan user:create-admin`.

## Testes e verificação

A suíte da API roda em **MySQL real** (não SQLite), no banco `estoquepro_test`,
para exercitar `CHECK`, `lockForUpdate` e a colação do banco. O container cria
`estoquepro_test` no primeiro start via `docker/mysql/init/`.

```bash
# primeira vez, ou após alterar docker/mysql/init/ (recria o volume):
# ATENÇÃO: down -v apaga os dados locais
docker compose down -v
docker compose up -d db
docker compose ps   # healthy

cd api && php artisan test   # 129 testes / 681 asserções
cd api && php artisan stock:reconcile
cd web && npm run build
cd web && npm run lint
```

Concorrência real (duas conexões disputando o mesmo produto):

```bash
scripts/stock-concurrency.sh   # 5 iterações; espera 1 sucesso + 1 SALDO_INSUFICIENTE
```

O harness usa o banco descartável `estoquepro_concurrency` e não toca em
`estoquepro`/`estoquepro_test`. Opções: `ITERATIONS=10`, `KEEP_DB=1`.

## Segurança

- Login com **rate limit** de 5 tentativas por 15 minutos por e-mail + IP; excedeu,
  responde `429` com `Retry-After`.
- Respostas com `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` e
  `Referrer-Policy: no-referrer`; HSTS em HTTPS.
- CSV com escaping RFC 4180 e sanitização de fórmula apenas em texto.
- `composer audit` sem advisories; `.env`/`vendor`/`node_modules` fora do Git.
- Pendências de decisão de produto: expiração de tokens Sanctum e guarda de
  "último admin" (não alteradas no hardening).

## Reconciliação de estoque

`products.stock_balance` é um cache do saldo real. O comando compara esse cache
com a soma das movimentações (`entrada` soma, `saida` subtrai):

```bash
cd api
php artisan stock:reconcile        # audita; exit 1 se houver divergência
php artisan stock:reconcile --fix  # corrige o cache; exit 0
```

O `--fix` corrige **apenas o cache**, em transação com lock; não cria, apaga nem
altera movimentações. Se a divergência vier de movimentação faltante/duplicada,
ajuste o histórico antes: o comando não inventa movimentos.

## Relatórios e CSV seguro

Quatro endpoints autenticados (admin e operador):

- `GET /api/reports/stock-position` — posição atual; filtros `q`, `category_id`,
  `include_inactive`.
- `GET /api/reports/movements` — movimentações; `from`/`to` obrigatórios
  (`YYYY-MM-DD`), filtros `product_id`, `type` e `user_id`.
- `GET /api/reports/below-min` — ativos com saldo menor ou igual ao mínimo.
- `GET /api/reports/top-exits` — mais saídas líquidas do mês; `month` (`YYYY-MM`,
  padrão atual) e `limit` (1–50, padrão 10).

Os três primeiros são paginados em 20 no JSON. `format=csv` baixa o relatório
**completo, sem paginação**, com os mesmos filtros: UTF-8 com BOM (`EF BB BF`),
separador `;`, CRLF, cabeçalho pt-BR, datas `DD/MM/AAAA HH:MM` no fuso da
aplicação e dinheiro `12,34`. O nome do arquivo vem em `Content-Disposition`
(ex.: `posicao-estoque-2026-12-09.csv`).

Células de texto iniciadas por `=`, `+`, `-` ou `@` recebem apóstrofo (`'`) para
evitar injeção de fórmula em planilhas; números negativos (ex.: `-2`) permanecem
numéricos. Campos com `;`, aspas ou quebra de linha seguem RFC 4180. O CSV é
emitido em streaming, em chunks de 500 linhas, com eager loading por chunk.

## Arquitetura e decisões

- **Monorepo:** `api/` (Laravel) e `web/` (React); a API é a fronteira de contrato.
- **Saldo:** `SUM(movimentações)` é a fonte da verdade; `products.stock_balance` é
  cache atualizado na mesma transação com `lockForUpdate`. `stock:reconcile`
  audita e corrige o cache.
- **Imutabilidade:** movimentações não têm update/delete; correção só por estorno
  integral referenciando a original (`reversal_of_id` único). O model bloqueia
  `updating`/`deleting`.
- **Dinheiro em centavos:** inteiros no banco/API; conversão para R$ só na borda.
- **Timezone:** `APP_TIMEZONE=America/Fortaleza` para exibição/período;
  `DB_TIMEZONE=-03:00` na conexão para que `TIMESTAMP` armazene UTC internamente.
- **CSV:** BOM, `;`, CRLF, escaping RFC 4180 e sanitização de fórmula apenas em
  texto.
- **Testes:** suíte em MySQL real, com smoke de `CHECK`, concorrência,
  reconciliação e bordas de autorização/segurança.
- **Hardening:** throttle de login, headers defensivos, seeders via `config()`
  com guard `local`, busca com wildcards literais e CSV em streaming.

## Limitações e próximos passos

- **Deploy público:** web em https://estoquepro-web.vercel.app · API em https://api-production-0bc46381.up.railway.app (Railway + MySQL gerenciado). Login demo: `admin@estoquepro.local` / `password` (admin) e `operador@estoquepro.local` / `password` (operador).
- Sem e-mail/WhatsApp/notificações externas; sem leitor de código de barras.
- Um único almoxarifado/loja; sem transferência entre depósitos.
- Sem estorno parcial, histórico completo de preços ou exclusão/inativação de
  usuário.
- Sem expiração automática de token e sem trava de "último admin" (decisões de
  produto pendentes).
- Próximos passos possíveis: deploy (API + SPA + MySQL gerenciado), CI, múltiplos
  depósitos e notificações.

## Especificação

A fonte de verdade do escopo está em [`.specs/`](.specs/):

- [`.specs/project/PROJECT.md`](.specs/project/PROJECT.md)
- [`.specs/project/ROADMAP.md`](.specs/project/ROADMAP.md)
- [`.specs/features/mvp/spec.md`](.specs/features/mvp/spec.md) — RN2.1–RN2.10 com critérios de aceite
- [`.specs/features/mvp/design.md`](.specs/features/mvp/design.md)
- [`.specs/features/mvp/tasks.md`](.specs/features/mvp/tasks.md)

## Status

**M8 — concluído (2026-12-09).** MVP funcional com autenticação/papéis, catálogo,
movimentações auditáveis, alertas/dashboard, quatro relatórios com CSV seguro,
gestão de usuários e documentação.
**Pós-M8:** hardening de API (throttle, headers, CSV em streaming, seeders
isolados) com 129 testes/681 asserções.
**Redesign “Balcão em Ordem” (2026-12-10):** shell operacional, navegação mobile
com drawer, hierarquia de estoque e microcopy revisada; capturas reais
autenticadas em 1440/768/390. Deploy público ativo (web + API — ver links nas Limitações).
