# Tasks — MVP EstoquePro

Status: [x] Em planejamento (spec escrita, aguardando gate) · [ ] Em execução · [ ] Concluído
Regra: uma tarefa por commit coeso; gate verde antes da próxima. `[P]` = paralelizável
com a tarefa imediatamente anterior de mesma fase, sem conflito de arquivos.

## Fase M1 — Scaffold

### T01 — MySQL 8 via Docker Compose
**O quê:** Subir MySQL 8 com healthcheck, volume e credenciais por `.env`.
**Onde:** `docker-compose.yml`, `.env.example` (raiz)
**Depende de:** nenhuma · **Paralela:** N
**Feito quando:**
- [ ] `docker compose up -d db` sobe e fica `healthy`.
- [ ] Conexão testada a partir da API local.
**Gate:** `docker compose ps` → `healthy`
**Rastreabilidade:** R15, arquitetura

### T02 — Esqueleto da API (Laravel 12 + Sanctum)
**O quê:** Criar `api/` com Laravel 12, PHP 8.2, Sanctum, CORS, `.env.example`,
`APP_TIMEZONE`, conexão MySQL em UTC e rota `/api/health`.
**Onde:** `api/`
**Depende de:** T01 · **Paralela:** N
**Feito quando:**
- [ ] `php artisan about` roda; `php artisan route:list` mostra `/api/health`.
- [ ] `/api/health` retorna `{status:"ok",db:"ok"}`.
**Gate:** `curl -s localhost:8000/api/health` → `ok`
**Rastreabilidade:** R01, R16

### T03 — Esqueleto do web (React + Vite + TS)
**O quê:** Criar `web/` com Vite, TypeScript, React Router, layout base e `ApiClient` vazio.
**Onde:** `web/`
**Depende de:** nenhuma · **Paralela:** [P] com T02
**Feito quando:**
- [ ] `npm run build` sem erro.
- [ ] Shell de navegação renderiza rotas placeholder.
**Gate:** `cd web && npm run build` → exit 0
**Rastreabilidade:** R18

### T04 — Migrações e constraints do domínio
**O quê:** Migrar `users`, `categories`, `suppliers`, `products`, `stock_movements`
com FKs `restrict`, unique de SKU e `reversal_of_id`, CHECKs de saldo/quantidade.
**Onde:** `api/database/migrations/`
**Depende de:** T02 · **Paralela:** N
**Feito quando:**
- [ ] `migrate:fresh` cria tudo.
- [ ] Índices/constraints conferidos no schema.
**Gate:** `php artisan migrate:fresh` → exit 0
**Rastreabilidade:** R04, R07, R08, R15

### T05 — Factories, DemoSeeder e comando de admin
**O quê:** Factories de todas as entidades; `DemoSeeder` separado (dados coerentes);
`user:create-admin` interativo.
**Onde:** `api/database/{factories,seeders}`, `api/app/Console/Commands`
**Depende de:** T04 · **Paralela:** [P] com T06
**Feito quando:**
- [ ] `migrate:fresh --seed` popula demo em `local`.
- [ ] Nenhum dado de demo é criado em `production`.
**Gate:** `php artisan migrate:fresh --seed` → seed ok e contagens coerentes (reconciliação validada na T22)
**Rastreabilidade:** R17

### T06 — README real do scaffold
**O quê:** Substituir placeholders por comandos reais de DB/API/web e variáveis de ambiente.
**Onde:** `README.md`, `.env.example`
**Depende de:** T01–T03 · **Paralela:** N
**Feito quando:**
- [ ] Outra pessoa consegue subir local seguindo o README.
- [ ] README não promete feature não implementada.
**Gate:** revisão manual + `docker compose up` + `npm run build`
**Rastreabilidade:** regra geral

## Fase M2 — Auth e permissões

### T07 — Login/logout/me com token
**O quê:** Endpoints de autenticação Sanctum; sem auto-registro; 401 padronizado.
**Onde:** `api/app/Http/Controllers/Api/AuthController.php`, `routes/api.php`
**Depende de:** T02 · **Paralela:** N
**Feito quando:**
- [ ] Login válido retorna token + usuário; inválido retorna 422/401 sem vazar detalhe.
- [ ] `/me` exige token; `/logout` revoga.
**Gate:** `php artisan test --filter=AuthTest`
**Rastreabilidade:** R01

### T08 — Papéis, middleware e envelope de erro
**O quê:** Enum `UserRole`, middleware `role`, policies base, `DomainException` +
handler com `{message,code,details}`.
**Onde:** `api/app/{Enums,Http/Middleware,Exceptions,Policies}`
**Depende de:** T07 · **Paralela:** N
**Feito quando:**
- [ ] Rota de admin responde 403 para operador e 401 sem token.
- [ ] Erros de domínio saem no envelope definido.
**Gate:** `php artisan test --filter=AuthorizationTest`
**Rastreabilidade:** R11

### T09 — CRUD de usuários (admin)
**O quê:** Listar/criar/editar usuário e papel; sem endpoint de exclusão.
**Onde:** `UserController`, `UserRequest`, `UserResource`
**Depende de:** T08 · **Paralela:** N
**Feito quando:**
- [ ] Admin cria admin/operador; e-mail único validado.
- [ ] Operador recebe 403 em todos os endpoints.
**Gate:** `php artisan test --filter=UserManagementTest`
**Rastreabilidade:** R02, RN2.8

### T10 — Testes de autenticação e permissão
**O quê:** Cobrir 401/403, papéis e revogação de token.
**Onde:** `api/tests/Feature/AuthTest.php`, `AuthorizationTest.php`
**Depende de:** T07–T09 · **Paralela:** N
**Feito quando:** suíte de auth verde.
**Gate:** `php artisan test --filter='Auth|Authorization'`
**Rastreabilidade:** R01, R02, R11

## Fase M3 — Catálogo

### T11 — CRUD de categorias
**O quê:** Listar (ambos), criar/editar/excluir (admin); bloquear exclusão com produto.
**Onde:** `CategoryController`, `CategoryRequest`, policy
**Depende de:** T08 · **Paralela:** [P] com T12
**Feito quando:**
- [ ] Nome único; exclusão em uso → 422 `CATEGORIA_EM_USO`.
**Gate:** `php artisan test --filter=CategoryTest`
**Rastreabilidade:** R03

### T12 — CRUD de fornecedores
**O quê:** Listar (ambos), criar/editar/excluir (admin); bloquear exclusão com produto.
**Onde:** `SupplierController`, `SupplierRequest`
**Depende de:** T08 · **Paralela:** [P] com T11
**Feito quando:**
- [ ] Exclusão em uso → 422 `FORNECEDOR_EM_USO`; e-mail opcional válido.
**Gate:** `php artisan test --filter=SupplierTest`
**Rastreabilidade:** R03

### T13 — Produtos: CRUD, SKU e validações
**O quê:** Criar/editar/ver com normalização de SKU (trim+upper), unicidade global,
categoria obrigatória, fornecedor opcional, centavos inteiros, mínimo inteiro.
**Onde:** `ProductController`, `ProductRequest`, `ProductResource`, `Product` model
**Depende de:** T11, T12 · **Paralela:** N
**Feito quando:**
- [ ] SKU duplicado → 422 `SKU_DUPLICADO` (inclusive inativo).
- [ ] Preço decimal/negativo rejeitado; `stock_balance` não é editável por payload.
**Gate:** `php artisan test --filter=ProductSkuTest`
**Rastreabilidade:** R04

### T14 — Regra de margem com confirmação
**O quê:** Venda < custo exige `confirm_below_cost`; gravar quem/quando; limpar ao normalizar.
**Onde:** `ProductController`/`ProductRequest` + colunas no model
**Depende de:** T13 · **Paralela:** N
**Feito quando:**
- [ ] Sem confirmação → 422 `MARGEM_ABAIXO_DO_CUSTO` com valores.
- [ ] Com confirmação → campos preenchidos; ao subir venda ≥ custo → NULL.
- [ ] Edição só de nome não reexige confirmação.
**Gate:** `php artisan test --filter=MarginTest`
**Rastreabilidade:** R05, RN2.6

### T15 — Exclusão segura e inativação
**O quê:** `DELETE` só sem movimentações; `PATCH status` para inativar/reativar.
**Onde:** `ProductController`, `ProductPolicy`
**Depende de:** T13 · **Paralela:** [P] com T16
**Feito quando:**
- [ ] Com movimentação → 422 `PRODUTO_COM_MOVIMENTACOES`.
- [ ] Sem movimentação → 204; inativação preserva histórico.
**Gate:** `php artisan test --filter=ProductDeletionTest`
**Rastreabilidade:** R10, RN2.7

### T16 — Busca e paginação de produtos
**O quê:** `q` por nome/SKU/categoria, filtros, inativos ocultos, 20 por página fixo.
**Onde:** `ProductController@index`, query scope
**Depende de:** T13 · **Paralela:** [P] com T15
**Feito quando:**
- [ ] 21 produtos → 20/1; `per_page` do cliente ignorado.
- [ ] Busca case-insensitive por nome, SKU e categoria.
**Gate:** `php artisan test --filter=ProductSearchTest`
**Rastreabilidade:** R13, RN2.10

### T17 — Testes do catálogo
**O quê:** Consolidar RN2.1, RN2.6, RN2.7, RN2.8 (produtos) e RN2.10.
**Onde:** `api/tests/Feature/Catalog*`
**Depende de:** T11–T16 · **Paralela:** N
**Feito quando:** critérios AC2.1.x, AC2.6.x, AC2.7.x, AC2.10.x verdes.
**Gate:** `php artisan test --filter='Product|Catalog|Margin'`
**Rastreabilidade:** RN2.1, RN2.6, RN2.7, RN2.10

## Fase M4 — Estoque

### T18 — Modelo de movimentação e imutabilidade
**O quê:** Enum de tipo, model sem `updated_at`, guards que lançam em `updating/deleting`,
relação de estorno, `balance_after`.
**Onde:** `StockMovement` model, `MovementType` enum
**Depende de:** T04 · **Paralela:** N
**Feito quando:**
- [ ] `update`/`delete` via model lança exceção.
- [ ] Nenhuma rota de edição/exclusão de movimentação existe.
**Gate:** `php artisan test --filter=MovementImmutabilityTest`
**Rastreabilidade:** R08, RN2.4

### T19 — Registro de entrada
**O quê:** `POST /movements` tipo entrada: incrementa saldo, grava usuário do token e
`balance_after`; motivo opcional.
**Onde:** `CreateMovement` action, `MovementController`, `MovementRequest`
**Depende de:** T18 · **Paralela:** [P] com T22
**Feito quando:**
- [ ] Saldo incrementa; `user_id`/`created_at` do cliente são ignorados.
- [ ] Quantidade inválida → 422.
**Gate:** `php artisan test --filter=EntryMovementTest`
**Rastreabilidade:** R07, RN2.3

### T20 — Saída com lock e validação de saldo
**O quê:** Saída em transação com `lockForUpdate`, bloqueio de negativo e mensagem com
saldo atual; motivo obrigatório; produto inativo bloqueado.
**Onde:** `CreateMovement`, `MovementRequest`
**Depende de:** T19 · **Paralela:** N
**Feito quando:**
- [ ] `quantity > saldo` → 422 `SALDO_INSUFICIENTE` com saldo; nada gravado.
- [ ] Concorrência não deixa saldo negativo.
- [ ] Inativo → 422 `PRODUTO_INATIVO`; saída sem motivo → 422 `MOTIVO_OBRIGATORIO`.
**Gate:** `php artisan test --filter=ExitMovementTest`
**Rastreabilidade:** R06, R07, RN2.2, RN2.3

### T21 — Estorno
**O quê:** `POST /movements/{id}/reversal`: inverso integral, referência à original,
motivo obrigatório, sem estorno de estorno/duplo, valida saldo, permite inativo.
**Onde:** `ReverseMovement` action, rota e request
**Depende de:** T20 · **Paralela:** N
**Feito quando:**
- [ ] Estorno cria movimento oposto e mantém a original.
- [ ] Duplo → `MOVIMENTO_JA_ESTORNADO`; de estorno → `ESTORNO_DE_ESTORNO`.
- [ ] Estorno de entrada sem saldo → `SALDO_INSUFICIENTE`.
**Gate:** `php artisan test --filter=ReversalTest`
**Rastreabilidade:** R08, RN2.4

### T22 — Comando de reconciliação
**O quê:** `stock:reconcile [--fix]` compara cache × SUM, reporta, corrige com lock, exit code.
**Onde:** `api/app/Console/Commands/ReconcileStock.php`
**Depende de:** T18 · **Paralela:** [P] com T19
**Feito quando:**
- [ ] Divergência forçada é detectada (exit 1).
- [ ] `--fix` corrige só o cache e passa (exit 0).
**Gate:** `php artisan stock:reconcile` → 0 divergências após suíte
**Rastreabilidade:** R15

### T23 — Testes de estoque e concorrência
**O quê:** Consolidar RN2.2/2.3/2.4, incluindo teste de duas saídas paralelas e
estorno em produto inativo.
**Onde:** `api/tests/Feature/Stock*`
**Depende de:** T19–T22 · **Paralela:** N
**Feito quando:** AC2.2.x, AC2.3.x, AC2.4.x, AC2.7.4/5 verdes.
**Gate:** `php artisan test --filter='Movement|Reversal|Concurrency'`
**Rastreabilidade:** RN2.2, RN2.3, RN2.4, RN2.7

## Fase M5 — Alertas e dashboard

### T24 — Consulta de alertas e dashboard
**O quê:** `GET /dashboard`: contagem de ativos, valor de estoque, abaixo do mínimo,
movimentos de hoje, lista de alertas (ativos, `<=`, ordenada por déficit) e últimos 10.
**Onde:** `DashboardController`, `Product::belowMinimum` scope
**Depende de:** T20 · **Paralela:** N
**Feito quando:**
- [ ] Saldo `==` mínimo aparece; inativo não aparece; `min=0/saldo=0` aparece.
**Gate:** `php artisan test --filter=DashboardTest`
**Rastreabilidade:** R09, RN2.5

### T25 — Testes de alerta
**O quê:** Cobrir AC2.5.x (incluindo dashboard e relatório abaixo do mínimo).
**Onde:** `api/tests/Feature/AlertTest.php`
**Depende de:** T24 · **Paralela:** N
**Feito quando:** AC2.5.1–4 verdes.
**Gate:** `php artisan test --filter=AlertTest`
**Rastreabilidade:** RN2.5

## Fase M6 — Relatórios e CSV

### T26 — Relatório de posição de estoque
**O quê:** `GET /reports/stock-position` com filtros, valor em estoque e status.
**Onde:** `ReportService@stockPosition`, `ReportController`
**Depende de:** T24 · **Paralela:** [P] com T27
**Feito quando:** `valor = saldo*custo`; inativo sob filtro; 20/página.
**Gate:** `php artisan test --filter=StockPositionReportTest`
**Rastreabilidade:** R12, RN2.9

### T27 — Relatório de movimentações por período
**O quê:** `GET /reports/movements` com `from`/`to` inclusivos no fuso, filtros e totais.
**Onde:** `ReportService@movements`
**Depende de:** T24 · **Paralela:** [P] com T26
**Feito quando:** limites de dia corretos; `from>to` → 422; totais conferem.
**Gate:** `php artisan test --filter=MovementsReportTest`
**Rastreabilidade:** R12, RN2.9, R16

### T28 — Relatório abaixo do mínimo
**O quê:** `GET /reports/below-min` com déficit e ordenação.
**Onde:** `ReportService@belowMinimum`
**Depende de:** T26 · **Paralela:** [P] com T29
**Feito quando:** só ativos; `<=`; déficit e ordem corretos.
**Gate:** `php artisan test --filter=BelowMinReportTest`
**Rastreabilidade:** R12, RN2.9

### T29 — Relatório de mais saídas no mês
**O quê:** `GET /reports/top-exits?month` com saídas líquidas (desconta estornos de saída).
**Onde:** `ReportService@topExits`
**Depende de:** T27 · **Paralela:** [P] com T28
**Feito quando:** mês inválido → 422; líquido/ordem/limite corretos; inclui inativos.
**Gate:** `php artisan test --filter=TopExitsReportTest`
**Rastreabilidade:** R12, RN2.9

### T30 — Exportação CSV comum
**O quê:** `CsvExporter` com `;`, BOM, CRLF, escaping, dinheiro com vírgula, filename e
`format=csv` nos 4 relatórios.
**Onde:** `api/app/Services/CsvExporter.php`, `ReportController`
**Depende de:** T26–T29 · **Paralela:** N
**Feito quando:**
- [ ] Cada relatório baixa CSV com cabeçalho correto e mesmos filtros.
- [ ] Acentos e valores abrem corretos no Excel pt-BR.
**Gate:** `php artisan test --filter=CsvExportTest` + inspeção manual do arquivo
**Rastreabilidade:** R14, RN2.9

### T31 — Testes de relatórios e CSV
**O quê:** Consolidar AC2.9.x e AC2.F5.
**Onde:** `api/tests/Feature/Reports*`
**Depende de:** T30 · **Paralela:** N
**Feito quando:** suíte de relatórios verde.
**Gate:** `php artisan test --filter='Report|Csv'`
**Rastreabilidade:** RN2.9, R14

## Fase M7 — Frontend

### T32 — Auth, ApiClient e guards
**O quê:** Tela de login, contexto de sessão, Bearer, logout, 401→login, `RequireRole`.
**Onde:** `web/src/{api,features/auth,app}`
**Depende de:** T03, T07 · **Paralela:** N
**Feito quando:** login/logout funcionam contra a API; rota admin bloqueada no front.
**Gate:** `npm run build` + teste manual
**Rastreabilidade:** R01, R11, R18

### T33 — Lista de produtos com busca e paginação
**O quê:** Tabela com busca, filtro de categoria, inativos (admin), paginação 20 e estados.
**Onde:** `web/src/features/products`
**Depende de:** T32, T16 · **Paralela:** [P] com T36
**Feito quando:** busca por nome/SKU/categoria e navegação de páginas funcionam.
**Gate:** `npm run build` + teste manual
**Rastreabilidade:** R13, RN2.10

### T34 — Formulário de produto e margem
**O quê:** Criar/editar com `MoneyInput`, aviso de margem e confirmação; ações de admin
escondidas para operador; inativar/reativar e excluir.
**Onde:** `web/src/features/products`
**Depende de:** T33, T14, T15 · **Paralela:** N
**Feito quando:** aviso de margem aparece e exige confirmação; operador não vê ações de escrita.
**Gate:** `npm run build` + teste manual do fluxo de margem
**Rastreabilidade:** R05, R10, R11

### T35 — Movimentações (entrada, saída, estorno)
**O quê:** Formulários e lista; erro de saldo exibindo saldo atual; motivo obrigatório;
estorno com confirmação; histórico sem ações de editar/apagar.
**Onde:** `web/src/features/movements`
**Depende de:** T32, T21 · **Paralela:** [P] com T37
**Feito quando:** saída acima do saldo mostra mensagem com saldo; estorno referencia original.
**Gate:** `npm run build` + teste manual
**Rastreabilidade:** R06, R07, R08, R18

### T36 — Dashboard
**O quê:** KPIs, lista de alertas e movimentações recentes.
**Onde:** `web/src/features/dashboard`
**Depende de:** T32, T24 · **Paralela:** [P] com T33
**Feito quando:** alertas do backend aparecem; estados vazio/erro tratados.
**Gate:** `npm run build` + teste manual
**Rastreabilidade:** R09, R18

### T37 — Telas de relatórios e download CSV
**O quê:** 4 relatórios com filtros, tabelas e botão de CSV.
**Onde:** `web/src/features/reports`
**Depende de:** T32, T30 · **Paralela:** [P] com T35
**Feito quando:** cada relatório renderiza e baixa CSV com os filtros da tela.
**Gate:** `npm run build` + teste manual dos 4 downloads
**Rastreabilidade:** R12, R14, R18

### T38 — Gestão de usuários (admin)
**O quê:** Lista/criação/edição de usuários e papéis; visível só para admin.
**Onde:** `web/src/features/users`
**Depende de:** T32, T09 · **Paralela:** N
**Feito quando:** admin cria operador e este loga com permissões restritas.
**Gate:** `npm run build` + teste manual
**Rastreabilidade:** R02, R11

## Fase M8 — Fechamento

### T39 — Seeders demo, README final e revisão
**O quê:** Ajustar dados de demo ao fluxo, capturar print/GIF, atualizar README e STATE,
rodar suíte completa e reconciliação.
**Onde:** `README.md`, `api/database/seeders`, `.specs/project/STATE.md`
**Depende de:** T32–T38 · **Paralela:** N
**Feito quando:**
- [ ] `migrate:fresh --seed` + fluxo manual completo funcionam.
- [ ] `php artisan test`, `npm run build`, `stock:reconcile` verdes.
- [ ] README com print/GIF e sem promessa falsa.
**Gate:** suíte completa + revisão do Maestro
**Rastreabilidade:** regra geral, R15, R17
