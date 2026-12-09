# Design — MVP EstoquePro

Atualizado em: 2026-12-09
Feature: MVP completo (Large). Consome `spec.md`; não redefine regra de negócio.

## Contexto arquitetural

Greenfield. Monorepo com API Laravel stateless (Sanctum tokens) e SPA React.
MySQL 8 local via Docker. Não há código legado nem integração externa.

## Problema a resolver

Garantir que o saldo exibido seja sempre consequência de movimentações imutáveis,
sem negativo sob concorrência, mantendo consultas rápidas e um rastro auditável.

## Opções consideradas

### Saldo

**A — Saldo só por `SUM(movimentações)`**
- Como: calcula agregado a cada leitura.
- Vantagens: uma única fonte, impossível divergir.
- Desvantagens: agregação em toda lista/dashboard; relatórios e busca ficam caros com histórico grande.

**B — Cache `stock_balance` + `SUM` como fonte da verdade (escolhida)**
- Como: coluna cache atualizada na mesma transação da movimentação, com `lockForUpdate`;
  `SUM` é a verdade; comando de reconciliação audita.
- Vantagens: leitura O(1), consistência transacional, divergência detectável.
- Desvantagens: duas representações; exige disciplina e reconciliação.

**C — Triggers no banco**
- Como: trigger `AFTER INSERT` atualiza saldo.
- Vantagens: centraliza no banco.
- Desvantagens: lógica escondida, difícil testar, migrações frágeis; lock implícito.

**Decisão: B.** Justificativa: melhor equilíbrio leitura/consistência para o porte do MVP;
a reconciliação cobre o risco de divergência. Trade-off aceito: manter cache e comando.

### Autenticação

**A — Sanctum token (escolhida):** SPA envia `Authorization: Bearer`; API stateless;
simples de rodar local e testar. Trade-off: token em `localStorage` (risco XSS aceito no MVP).
**B — Sanctum SPA/cookie:** mais seguro contra XSS, mas exige CSRF, sessão e CORS alinhados.
**C — Inertia:** um deploy só, porém foge da separação API/React pedida.

**Decisão: A**, conforme decisão do Maestro (Sanctum tokens).

### Imutabilidade

**A — Apenas ausência de rotas:** insuficiente (qualquer código pode chamar o modelo).
**B — Rotas ausentes + guard no model + testes (escolhida):** bloqueia `updating`/`deleting`
no Eloquent e cobre com teste. Trade-off: SQL direto ainda burla (risco aceito no MVP).
**C — Trigger `BEFORE UPDATE/DELETE`:** mais forte, mas acopla regra ao MySQL e complica migrações.

**Decisão: B.**

## Arquitetura da solução

### Estrutura do monorepo

```
EstoquePro/
├── docker-compose.yml          # mysql:8 + healthcheck
├── api/                        # Laravel 12
│   ├── app/
│   │   ├── Actions/            # CreateMovement, ReverseMovement, ReconcileStock...
│   │   ├── Enums/              # MovementType, UserRole
│   │   ├── Exceptions/         # DomainException + Handler
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   ├── Requests/
│   │   │   ├── Resources/
│   │   │   └── Middleware/EnsureRole.php
│   │   ├── Models/
│   │   ├── Policies/
│   │   └── Services/           # ReportService, CsvExporter
│   ├── database/{migrations,factories,seeders}
│   ├── routes/api.php
│   └── tests/{Feature,Unit}
├── web/                        # React + Vite + TS
│   ├── src/{api,app,components,features,pages,hooks,lib}
│   └── .env.example
├── .specs/
└── README.md
```

### Componentes

| Componente | Camada | Responsabilidade |
|---|---|---|
| `EnsureRole` + Policies | API | Aplicar matriz de permissões |
| `CreateMovement` | API/Action | Transação, lock, validação de saldo, cache, `balance_after` |
| `ReverseMovement` | API/Action | Estorno integral, regras de unicidade/profundidade |
| `ReconcileStock` (command) | API/Console | Comparar cache × SUM; `--fix` |
| `ReportService` | API | As 4 consultas com filtros e ordenação |
| `CsvExporter` | API | Serialização `;` + BOM + escaping |
| `ProductSearch` | API | Busca nome/SKU/categoria + paginação 20 |
| `ApiClient` | Web | `fetch` com Bearer, tratamento de 401/403/422 |
| `AuthProvider` / `RequireRole` | Web | Sessão local e guards de rota |
| `MoneyInput` / `money.ts` | Web | Centavos ↔ texto pt-BR |

### Fluxo de dados — saída

```
POST /api/movements {product_id, type:"saida", quantity, reason}
  → EnsureRole (autenticado)
  → FormRequest (quantity int>0, reason obrigatório p/ saída)
  → DB::transaction
      → SELECT product FOR UPDATE
      → produto inativo? 422 PRODUTO_INATIVO
      → saldo - qtd < 0? 422 SALDO_INSUFICIENTE (saldo atual)
      → stock_balance -= qtd
      → INSERT stock_movements (type, qty, user_id do token, reason, balance_after)
  → 201 {movement, stock_balance}
```

### Fluxo de dados — estorno

```
POST /api/movements/{id}/reversal {reason}
  → carrega original (404 se não existir)
  → original é estorno? 422 ESTORNO_DE_ESTORNO
  → já estornada? 422 MOVIMENTO_JA_ESTORNADO
  → DB::transaction
      → SELECT product FOR UPDATE (permite inativo)
      → tipo oposto; saldo resultante < 0? 422 SALDO_INSUFICIENTE
      → atualiza cache; INSERT movimento com reversal_of_id = original.id
  → 201
```

### Modelo de dados

**users**
```
id, name varchar(150), email varchar(190) unique, password varchar(255),
role enum('admin','operador') default 'operador', timestamps
```

**categories**
```
id, name varchar(100) unique, timestamps
```

**suppliers**
```
id, name varchar(150), email varchar(190) nullable, phone varchar(30) nullable, timestamps
```

**products**
```
id
sku varchar(64) unique
name varchar(150)
category_id FK categories restrict
supplier_id FK suppliers nullable restrict
cost_price_cents bigint unsigned default 0
sale_price_cents bigint unsigned default 0
min_stock int unsigned default 0
stock_balance int not null default 0  -- CHECK (stock_balance >= 0)
is_active boolean default true
below_cost_confirmed_by FK users nullable restrict
below_cost_confirmed_at timestamp nullable
timestamps
índices: (category_id), (supplier_id), (is_active, name), (stock_balance, min_stock)
```

**stock_movements**
```
id
product_id FK products restrict
user_id FK users restrict
type enum('entrada','saida')
quantity int unsigned  -- CHECK (quantity > 0)
reason varchar(500) nullable
reversal_of_id FK stock_movements nullable UNIQUE restrict
balance_after int not null  -- CHECK (balance_after >= 0)
created_at timestamp not null  -- sem updated_at
índices: (product_id, created_at), (created_at), (user_id)
```

Decisões de schema:
- Exclusão física de produto só é possível sem movimentações; FK `restrict` é o backstop.
- `reversal_of_id` único impede estorno duplo no banco.
- `balance_after` é snapshot para auditoria; não substitui o `SUM`.
- Dinheiro `bigint unsigned` em centavos; nunca `decimal`/`float`.

### Contratos de interface

Todas as rotas em `/api`, JSON, autenticadas por Bearer exceto login e health.

| Método | Rota | Papel | Corpo / Query | Resposta |
|---|---|---|---|---|
| POST | `/login` | público | `{email,password}` | `{token,user}` |
| POST | `/logout` | ambos | — | `204` |
| GET | `/me` | ambos | — | `{user}` |
| GET/POST | `/users` | admin | `{name,email,password,role}` | lista/`201` |
| GET/PUT | `/users/{id}` | admin | `{name,email,role,password?}` | `{user}` |
| GET | `/categories` | ambos | — | lista |
| POST/PUT/DELETE | `/categories[/{id}]` | admin | `{name}` | CRUD |
| GET | `/suppliers` | ambos | — | lista |
| POST/PUT/DELETE | `/suppliers[/{id}]` | admin | `{name,email?,phone?}` | CRUD |
| GET | `/products` | ambos | `q,category_id,include_inactive,page` | `{data,meta,links}` |
| POST | `/products` | admin | `{sku,name,category_id,supplier_id?,cost_price_cents,sale_price_cents,min_stock,confirm_below_cost?}` | `201` |
| GET/PUT/DELETE | `/products/{id}` | admin (GET ambos) | idem / — | produto/`204` |
| PATCH | `/products/{id}/status` | admin | `{is_active}` | produto |
| GET | `/products/{id}/movements` | ambos | `page` | movimentos |
| POST | `/movements` | ambos | `{product_id,type,quantity,reason?}` | `201` |
| POST | `/movements/{id}/reversal` | ambos | `{reason}` | `201` |
| GET | `/movements` | ambos | `product_id,type,from,to,page` | lista |
| GET | `/dashboard` | ambos | — | KPIs + alertas + recentes |
| GET | `/reports/stock-position` | ambos | `q,category_id,include_inactive,page,format` | JSON/CSV |
| GET | `/reports/movements` | ambos | `from,to,product_id,type,user_id,page,format` | JSON/CSV |
| GET | `/reports/below-min` | ambos | `page,format` | JSON/CSV |
| GET | `/reports/top-exits` | ambos | `month,limit,format` | JSON/CSV |
| GET | `/health` | público | — | `{status:"ok",db:"ok"}` |

Envelope de erro:
```json
{ "message": "...", "code": "SALDO_INSUFICIENTE", "details": { "stock_balance": 3, "requested": 5 } }
```
Validação de campo: `422 {message, code:"VALIDACAO", errors:{campo:[...]}}`.

Códigos: `VALIDACAO`, `SKU_DUPLICADO`, `SALDO_INSUFICIENTE`, `MOTIVO_OBRIGATORIO`,
`MARGEM_ABAIXO_DO_CUSTO`, `PRODUTO_COM_MOVIMENTACOES`, `PRODUTO_INATIVO`,
`MOVIMENTO_JA_ESTORNADO`, `ESTORNO_DE_ESTORNO`, `CATEGORIA_EM_USO`,
`FORNECEDOR_EM_USO`, `DATA_INVALIDA`, `NAO_AUTENTICADO`, `SEM_PERMISSAO`.

### Estratégia de erro

| Cenário | Comportamento | Retry |
|---|---|---|
| Sem token/expirado | 401 `NAO_AUTENTICADO`; web limpa sessão e vai ao login | Não |
| Papel sem permissão | 403 `SEM_PERMISSAO` | Não |
| Validação de campo | 422 `VALIDACAO` + `errors` | Não |
| Regra de domínio | 422 com código específico, sem efeito colateral | Não |
| SKU/estorno duplicado sob corrida | captura de `QueryException` de unique → 422 do código correspondente | Não |
| Banco indisponível | 500 genérico; healthcheck falha | Sim (operacional) |
| Movimentação em produto inativo | 422 `PRODUTO_INATIVO` | Não |

### Timezone e dinheiro

- `APP_TIMEZONE` (default `America/Fortaleza`); conexão MySQL com `DB_TIMEZONE`
  (default `-03:00`) no fuso da app, para que colunas `TIMESTAMP` armazenem UTC internamente.
- Escrita usa `now()` no fuso da app; o MySQL converte para UTC. Relatórios montam
  `from`/`to`/`month` no fuso da app (sem conversão dupla).
- API devolve ISO 8601; CSV usa `DD/MM/AAAA HH:MM` no fuso da app.
- Dinheiro sempre inteiro em centavos; UI converte na borda; CSV formata com vírgula.

### Reconciliação

`php artisan stock:reconcile [--fix]`
- Percorre produtos e compara `stock_balance` com
  `SUM(CASE type WHEN 'entrada' THEN quantity ELSE -quantity END)`.
- Sem `--fix`: lista divergências e sai com código 1 se houver.
- Com `--fix`: corrige dentro de transação com lock e sai 0; loga cada ajuste.
- Nunca altera movimentações (só o cache).

### Seeders e dados

- `DatabaseSeeder` chama `DemoSeeder` apenas quando `APP_ENV=local` e `SEED_DEMO=true`.
- `DemoSeeder`: 2 usuários (admin/operador), categorias, fornecedores, ~12 produtos com
  saldos variados (alguns abaixo do mínimo) e histórico de movimentações coerente com o saldo.
- Credenciais de demo vêm de env (`DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD`), com fallback
  documentado **apenas no seeder**.
- Admin de ambiente real: `php artisan user:create-admin` (interativo).
- Factories para testes; nenhum dado fixo em controllers/serviços.

### Frontend

- React Router; rotas: `/login`, `/` (dashboard), `/products`, `/products/new`,
  `/products/:id`, `/products/:id/edit`, `/movements`, `/movements/new`, `/reports`, `/users`.
- `AuthProvider` guarda token (localStorage) + usuário; `RequireRole` protege `/users` e
  esconde ações de admin. Backend é a autoridade.
- `ApiClient` centraliza base URL, Bearer, parse de erros e 401.
- Formulários: React Hook Form + validação de borda; dinheiro via `MoneyInput`.
- UI/visual: decisões de design ficam para o milestone M7 com `@designer`; este documento
  fixa apenas estrutura e comportamento.
- Estados: loading/empty/error explícitos em listas e relatórios.

## Impacto em sistemas existentes

Nenhum (greenfield). O contrato da API é a fronteira entre `api/` e `web/`; mudanças de
payload exigem atualizar ambos e a spec.

## Plano de rollback

- Banco local: `php artisan migrate:rollback` / `migrate:fresh --seed`.
- Sem produção no MVP; rollback de código via Git.
- Reconciliação `--fix` recupera cache sem tocar no histórico.

## Dependências externas

MySQL 8, PHP 8.2, Composer, Node 20+. Nenhuma API paga. Docker apenas para o banco.

## Métricas de sucesso

- 100% dos critérios de aceite de `spec.md` cobertos por teste automatizado (ou teste manual
  documentado para CSV/UX).
- `stock:reconcile` sem divergências após a suíte.
- Teste de concorrência: saldo final nunca negativo.
- `php artisan test` e `npm run build` verdes no fechamento.
