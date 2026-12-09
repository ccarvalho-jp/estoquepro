# Spec — MVP EstoquePro

Atualizado em: 2026-12-09
Fontes: `docs/regras-de-negocio.md` (RN2.1–RN2.10), decisões do Maestro (COORDENACAO.md).
Rastreabilidade: cada requisito `Rnn` aponta para a RN correspondente.

## Contexto

Pequenos negócios controlam estoque em planilha. O saldo diverge, a ruptura é
descoberta tarde e não se sabe quais produtos giram. O MVP entrega catálogo,
movimentações auditáveis, alerta de mínimo, dashboard e relatórios.

## Problema real

O sintoma é "não sei o que tem no estoque". A causa é ausência de registro
confiável de entrada/saída e de uma regra única de saldo. A spec ataca a causa:
toda alteração de saldo nasce de uma movimentação imutável, validada contra o
saldo disponível.

## Atores e papéis

| Ator | Descrição | Papel técnico |
|---|---|---|
| Administrador | Gerencia usuários, catálogo, preços e configurações; vê tudo. | `admin` |
| Operador (estoquista) | Registra entradas/saídas e consulta estoque, relatórios e dashboard. | `operador` |
| Sistema | Valida saldo, SKU, margem, imutabilidade, permissões e relatórios. | — |

Sem auto-registro. Usuário é criado pelo administrador. Toda requisição autenticada
carrega o usuário responsável; `user_id` de movimentação vem do token, nunca do body.

## Matriz de permissões

| Capacidade | Admin | Operador | Observação |
|---|---|---|---|
| Login / logout / `me` | ✅ | ✅ | Token Sanctum |
| Listar/ver usuários | ✅ | ❌ 403 | |
| Criar/editar usuário e papel | ✅ | ❌ 403 | Sem endpoint de exclusão (preserva histórico) |
| CRUD categorias | ✅ | ❌ 403 (leitura ✅) | Exclusão bloqueada se houver produto |
| CRUD fornecedores | ✅ | ❌ 403 (leitura ✅) | Exclusão bloqueada se houver produto |
| Criar/editar produto (inclui preço) | ✅ | ❌ 403 | B01: confirmar leitura estrita |
| Excluir produto | ✅ | ❌ 403 | Só sem movimentações |
| Inativar/reativar produto | ✅ | ❌ 403 | |
| Listar/buscar produtos | ✅ | ✅ | Inativos ocultos por padrão |
| Registrar entrada | ✅ | ✅ | |
| Registrar saída | ✅ | ✅ | Motivo obrigatório |
| Estornar movimentação | ✅ | ✅ | Motivo obrigatório; B02 |
| Listar/ver movimentações | ✅ | ✅ | |
| Editar/apagar movimentação | ❌ | ❌ | 405/404 para todos |
| Dashboard e alertas | ✅ | ✅ | |
| Relatórios e CSV | ✅ | ✅ | Somente leitura |
| Comando de reconciliação | CLI | CLI | Sem rota HTTP |

> Permissão negada retorna **403** com envelope de erro. Não autenticado retorna **401**.

## Modelo de domínio (resumo)

Detalhe de schema e contratos em `design.md`.

| Entidade | Campos essenciais |
|---|---|
| `users` | id, name, email único, password, role (`admin`/`operador`), timestamps |
| `categories` | id, name único, timestamps |
| `suppliers` | id, name, email?, phone?, timestamps |
| `products` | id, sku único, name, category_id, supplier_id?, cost_price_cents, sale_price_cents, min_stock (obrigatório), stock_balance, is_active, below_cost_confirmed_by?, below_cost_confirmed_at?, timestamps |
| `stock_movements` | id, product_id, user_id, type (`entrada`/`saida`), quantity, reason?, reversal_of_id?, balance_after, created_at (sem updated_at) |

## Requisitos rastreáveis

| ID | Requisito | RN | Prioridade |
|---|---|---|---|
| R01 | Autenticação por token Sanctum e papéis admin/operador | RN2.8 | Must |
| R02 | Gestão de usuários exclusiva do admin | RN2.8 | Must |
| R03 | CRUD de categorias e fornecedores | MVP | Must |
| R04 | CRUD de produtos com SKU único normalizado | RN2.1 | Must |
| R05 | Preços em centavos e regra de margem com confirmação registrada | RN2.6 | Must |
| R06 | Saída bloqueada quando quantidade > saldo, com saldo na mensagem | RN2.2 | Must |
| R07 | Movimentação registra produto, tipo, quantidade, usuário, data/hora e motivo | RN2.3 | Must |
| R08 | Movimentações imutáveis; correção somente por estorno inverso | RN2.4 | Must |
| R09 | Alerta de estoque mínimo (saldo ≤ mínimo) e dashboard | RN2.5 | Must |
| R10 | Exclusão segura: com movimentação só inativa; sem movimentação exclui | RN2.7 | Must |
| R11 | Matriz de permissões aplicada no back e refletida no front | RN2.8 | Must |
| R12 | 4 relatórios com definição exata | RN2.9 | Must |
| R13 | Busca por nome/SKU/categoria com paginação fixa de 20 | RN2.10 | Must |
| R14 | Exportação CSV dos relatórios | MVP | Must |
| R15 | Saldo cache transacional + comando de reconciliação | Arquitetura | Must |
| R16 | Timezone configurável (padrão `America/Fortaleza`) | Arquitetura | Must |
| R17 | Seeders/factories separados do código; nada fixo em produção | Regra geral | Must |
| R18 | Frontend React cobre o fluxo principal | MVP | Must |

## Regras detalhadas

### RN2.1 — SKU único (R04)

- SKU obrigatório, 2–64 caracteres. Normalização: `trim` + maiúsculas antes de validar e salvar.
- Unicidade vale para **todos** os produtos, ativos ou inativos (index único).
- Criar com SKU de outro produto → `422 SKU_DUPLICADO`, nada é gravado.
- Editar mantendo o próprio SKU → permitido; trocar para SKU de outro → `422 SKU_DUPLICADO`.
- Produto excluído libera o SKU.

### RN2.2 — Estoque nunca negativo (R06)

- Toda saída valida `stock_balance - quantity >= 0` dentro de transação com
  `SELECT ... FOR UPDATE` na linha do produto.
- Saída inválida → `422 SALDO_INSUFICIENTE`, com `details.stock_balance`,
  `details.requested` e mensagem contendo o saldo atual. Nenhuma movimentação é criada.
- Saldo 0 + qualquer saída → bloqueado.
- Concorrência: duas saídas simultâneas não podem deixar saldo negativo; a segunda
  é validada contra o saldo já decrementado.
- `products.stock_balance` tem `CHECK (stock_balance >= 0)` como backstop.

### RN2.3 — Movimentação registrada (R07)

- Campos persistidos: `product_id`, `type`, `quantity`, `user_id` (do token),
  `created_at` (servidor), `reason` (quando exigido), `balance_after`.
- `quantity` inteiro `> 0` (máx. 1.000.000 por movimento).
- Produto nasce com `stock_balance = 0`; saldo inicial só existe via entrada registrada
  (o cadastro não aceita saldo inicial).
- `reason`: obrigatório para `saida` e para todo estorno; opcional para `entrada`.
  Quando informado: 3–500 caracteres.
- Cliente não define `user_id` nem `created_at`; campos enviados são ignorados/rejeitados.
- Toda movimentação retorna o saldo resultante (`balance_after`).

### RN2.4 — Sem edição de histórico (R08)

- Não existem rotas `PUT/PATCH/DELETE /movements/{id}` → `405`/`404`.
- Modelo bloqueia `updating`, `deleting` e `saving` de registro existente (exceção de domínio).
- Estorno:
  - cria **nova** movimentação de tipo oposto, mesma quantidade, `reversal_of_id` = original;
  - `reason` obrigatório;
  - original não pode ser um estorno (sem estorno de estorno) → `422 ESTORNO_DE_ESTORNO`;
  - cada movimentação só pode ser estornada uma vez (índice único em `reversal_of_id`)
    → `422 MOVIMENTO_JA_ESTORNADO`;
  - estorno de entrada valida saldo (pode deixar negativo? não) → `422 SALDO_INSUFICIENTE`;
  - estorno é permitido mesmo com produto inativo (correção de histórico — B02);
  - a original permanece intacta.

### RN2.5 — Alerta de estoque mínimo (R09)

- Produto **ativo** entra em alerta quando `stock_balance <= min_stock`.
- `min_stock = 0` e saldo `0` → em alerta (regra é `<=`).
- Produto inativo não entra em alerta, mesmo abaixo do mínimo.
- Alerta é calculado por query (sem flag persistida) → sempre consistente com o saldo.
- Dashboard exibe contagem, lista ordenada por déficit (`min_stock - stock_balance`) desc
  e movimentações recentes.

### RN2.6 — Margem (R05)

- Preços são inteiros em centavos, `>= 0`. API rejeita decimal/float.
- Ao criar/editar produto cujo preço de venda fica **abaixo** do custo:
  - sem `confirm_below_cost: true` → `422 MARGEM_ABAIXO_DO_CUSTO` com os dois valores;
  - com `confirm_below_cost: true` (somente admin chega aqui) → grava
    `below_cost_confirmed_by` (usuário) e `below_cost_confirmed_at` (agora).
- Se o resultado fica `sale >= cost`, os campos de confirmação são limpos (`NULL`).
- Atualização que não altera preço (ex.: nome) não pede nova confirmação e preserva o registro.
- Operador não altera preço (não tem acesso à edição de produto) → `403`.

### RN2.7 — Exclusão segura (R10)

- `DELETE /products/{id}`:
  - 0 movimentações → exclusão física, `204`;
  - ≥ 1 movimentação → `422 PRODUTO_COM_MOVIMENTACOES`, mensagem sugere inativar.
- `PATCH /products/{id}/status` com `{ "is_active": false }` (admin) → inativa, histórico intacto.
- Reativação permitida a qualquer momento.
- Produto inativo:
  - oculto por padrão nas listas; visível com `include_inactive=true`;
  - **bloqueia** novos movimentos normais (`422 PRODUTO_INATIVO`);
  - **permite** estorno (B02);
  - continua aparecendo em relatórios históricos e no relatório de mais saídas.

### RN2.8 — Permissões (R01, R02, R11)

- Aplicar a matriz de permissões no backend (middleware/policies). O front esconde
  ações proibidas, mas a decisão final é do backend.
- `403` para papel sem permissão; `401` sem token válido.
- Ninguém edita/apaga movimentações.
- Admin cria usuários; sem auto-registro público.

### RN2.9 — Relatórios (R12)

Todos aceitam `format=json` (padrão) ou `format=csv`. Período sempre no timezone da aplicação.

**1. Posição de estoque atual** — `GET /api/reports/stock-position`
- Filtros: `include_inactive` (padrão `false`), `category_id`, `q` (nome/SKU/categoria).
- Colunas: SKU, nome, categoria, fornecedor, custo (centavos), venda (centavos),
  mínimo, saldo, valor em estoque (`saldo * custo`), status (`OK`/`BAIXO`), atualizado em.
- Ordenação: nome asc. Paginação 20 (JSON); CSV exporta todas as linhas do filtro.

**2. Movimentações por período** — `GET /api/reports/movements`
- Obrigatórios: `from`, `to` (`YYYY-MM-DD`, inclusivos, início/fim do dia no fuso da app).
- `from > to` → `422 DATA_INVALIDA`.
- Filtros opcionais: `product_id`, `type`, `user_id`.
- Colunas: data/hora, produto, SKU, tipo, quantidade, delta assinado, usuário, motivo,
  estorno de (id original).
- Totais no `meta`: `entradas_qty`, `saidas_qty`, `saldo_liquido`.
  Estornos aparecem pelo próprio tipo e com referência à original.
- Ordenação: `created_at` desc; paginação 20; CSV sem paginação.

**3. Produtos abaixo do mínimo** — `GET /api/reports/below-min`
- Somente produtos **ativos** com `stock_balance <= min_stock`.
- Colunas: SKU, nome, categoria, saldo, mínimo, déficit (`min_stock - stock_balance`), fornecedor.
- Ordenação: déficit desc, nome asc. Paginação 20; CSV completo.

**4. Produtos com mais saídas no mês** — `GET /api/reports/top-exits?month=YYYY-MM`
- `month` padrão = mês corrente no fuso da app; inválido → `422 DATA_INVALIDA`.
- Métrica: **saídas líquidas** = `SUM(saída) - SUM(entradas que estornam saídas)` no mês.
- Colunas: produto, SKU, saídas brutas, estornos, saídas líquidas, nº de saídas.
- Somente linhas com líquido `> 0`; ordenação líquido desc, nome asc.
- `limit` padrão 10 (máx. 50) aplica-se ao JSON; o CSV ignora `limit` e exporta todos com líquido `> 0`.

### RN2.10 — Busca e paginação (R13)

- `GET /api/products?q=&category_id=&include_inactive=&page=`
- `q` vazio é ignorado; com valor, casa por `LIKE %q%` em **nome OU SKU OU nome da categoria**,
  case-insensitive (colação do banco), com `trim`.
- Paginação **fixa de 20** itens por página; `per_page` enviado pelo cliente é ignorado.
- Resposta: `data`, `meta { current_page, last_page, per_page: 20, total }`, `links`.
- Inativos excluídos por padrão. Ordenação: nome asc.
- Página além da última → `data` vazia, `meta` coerente (sem erro).

### CSV (R14)

- Separador `;`, quebra CRLF, UTF-8 **com BOM** (abre no Excel pt-BR).
- Cabeçalho em português, uma linha.
- Dinheiro: decimal com vírgula e 2 casas (`1234` centavos → `12,34`).
- Quantidades: inteiro. Datas: `DD/MM/AAAA HH:MM` no fuso da app.
- Campos com `;`, aspas ou quebra de linha são escapados com aspas duplas (RFC 4180).
- `Content-Type: text/csv; charset=UTF-8`; `Content-Disposition: attachment; filename="<relatorio>-<AAAA-MM-DD>.csv"`.
- CSV reflete exatamente os filtros da tela; sem paginação.

### Produto inativo em movimentações (consolidação)

| Cenário | Comportamento |
|---|---|
| Novo movimento normal em produto inativo | Bloqueado (`422 PRODUTO_INATIVO`) |
| Estorno de movimento de produto inativo | Permitido (corrige histórico), com validação de saldo |
| Lista de produtos padrão | Inativo oculto; `include_inactive=true` mostra |
| Relatório de posição | Inativo oculto por padrão; inclui com filtro |
| Relatório abaixo do mínimo | Inativo fora (só ativos) |
| Relatório de movimentações / mais saídas | Inativo incluído (histórico) |
| Exclusão de produto inativo com movimentações | Bloqueada |

## Fora do escopo

- Deploy público (adiado), CI/CD, múltiplas lojas/almoxarifados.
- Estorno parcial, edição de movimentação, exclusão de movimentação.
- Histórico completo de preços, aprovação em duas etapas.
- Notificações externas, código de barras, importação de NF/planilha.
- Exclusão de usuário (histórico referencia `user_id`).

## Critérios de aceite (testáveis por RN)

### RN2.1 — SKU único
- [ ] AC2.1.1 Criar produto com SKU já existente → `422 SKU_DUPLICADO`; total de produtos inalterado.
- [ ] AC2.1.2 `" abc-1 "` e `"ABC-1"` são o mesmo SKU (normalização) → segundo cadastro bloqueado.
- [ ] AC2.1.3 Editar produto mantendo o próprio SKU → `200`; trocar para SKU de outro → `422`.
- [ ] AC2.1.4 Criar, excluir (sem movimentações) e recriar com o mesmo SKU → `201`.

### RN2.2 — Estoque nunca negativo
- [ ] AC2.2.1 Saída com `quantity <= saldo` → `201`; saldo decrementado; `balance_after` correto.
- [ ] AC2.2.2 Saída com `quantity > saldo` → `422 SALDO_INSUFICIENTE`; mensagem contém o saldo atual; nenhum movimento criado.
- [ ] AC2.2.3 Duas saídas concorrentes cuja soma excede o saldo → exatamente uma sucede; saldo final `>= 0`.
- [ ] AC2.2.4 Saldo `0` + saída `1` → `422`.

### RN2.3 — Movimentação registrada
- [ ] AC2.3.1 Entrada grava produto, tipo, quantidade, `user_id` do token e `created_at` do servidor.
- [ ] AC2.3.2 Saída sem motivo → `422 MOTIVO_OBRIGATORIO`.
- [ ] AC2.3.3 `user_id`/`created_at` enviados no body não sobrescrevem os do servidor.
- [ ] AC2.3.4 Quantidade `0`, negativa ou fracionária → `422`.

### RN2.4 — Sem edição de histórico
- [ ] AC2.4.1 `PUT/PATCH/DELETE /api/movements/{id}` → `405`/`404`; registro inalterado.
- [ ] AC2.4.2 Tentativa de `update`/`delete` via modelo lança exceção; registro inalterado.
- [ ] AC2.4.3 Estorno cria novo movimento com tipo oposto, mesma quantidade e `reversal_of_id`; original intacta.
- [ ] AC2.4.4 Estornar duas vezes a mesma movimentação → `422 MOVIMENTO_JA_ESTORNADO`.
- [ ] AC2.4.5 Estornar um estorno → `422 ESTORNO_DE_ESTORNO`.
- [ ] AC2.4.6 Estorno sem motivo → `422 MOTIVO_OBRIGATORIO`.

### RN2.5 — Alerta de mínimo
- [ ] AC2.5.1 Saldo fica `== min_stock` após saída → produto aparece em `/dashboard` e `/reports/below-min`.
- [ ] AC2.5.2 Saldo `> min_stock` → fora do alerta.
- [ ] AC2.5.3 Produto inativo abaixo do mínimo → fora do alerta.
- [ ] AC2.5.4 `min_stock = 0` e saldo `0` → em alerta.

### RN2.6 — Margem
- [ ] AC2.6.1 Criar com `sale < cost` sem confirmação → `422 MARGEM_ABAIXO_DO_CUSTO` com os valores.
- [ ] AC2.6.2 Mesmo caso com `confirm_below_cost: true` → `201`; `below_cost_confirmed_by/at` preenchidos.
- [ ] AC2.6.3 Editar para `sale >= cost` → campos de confirmação `NULL`.
- [ ] AC2.6.4 Editar só o nome de produto abaixo do custo → `200` sem exigir nova confirmação.
- [ ] AC2.6.5 Operador tentando criar/editar produto → `403`.
- [ ] AC2.6.6 Preço decimal (`12.34`) → `422` de validação.

### RN2.7 — Exclusão segura
- [ ] AC2.7.1 Excluir produto sem movimentações → `204`; some do banco.
- [ ] AC2.7.2 Excluir produto com movimentações → `422 PRODUTO_COM_MOVIMENTACOES`.
- [ ] AC2.7.3 Inativar produto com movimentações → `200`, `is_active=false`, movimentações intactas.
- [ ] AC2.7.4 Novo movimento em produto inativo → `422 PRODUTO_INATIVO`.
- [ ] AC2.7.5 Estorno em produto inativo → permitido, saldo válido (B02).

### RN2.8 — Permissões
- [ ] AC2.8.1 Operador: `POST/PUT/DELETE /products` e alteração de preço → `403`.
- [ ] AC2.8.2 Operador: endpoints de usuários → `403`.
- [ ] AC2.8.3 Admin: todas as operações da matriz → sucesso.
- [ ] AC2.8.4 Nenhum papel edita/apaga movimentação.
- [ ] AC2.8.5 Sem token → `401` em rota protegida.

### RN2.9 — Relatórios
- [ ] AC2.9.1 Posição de estoque: valor em estoque = `saldo * custo`; filtro de inativo funciona.
- [ ] AC2.9.2 Movimentações: limites `from`/`to` inclusivos no fuso da app; totais do período corretos.
- [ ] AC2.9.3 Abaixo do mínimo: só ativos, critério `<=`, ordenado por déficit.
- [ ] AC2.9.4 Mais saídas: líquido desconta estornos de saída; ordenação e `limit` corretos.
- [ ] AC2.9.5 `from > to` e `month` inválido → `422 DATA_INVALIDA`.

### RN2.10 — Busca e paginação
- [ ] AC2.10.1 `q` encontra por nome, por SKU e por nome de categoria.
- [ ] AC2.10.2 21 produtos → página 1 com 20, página 2 com 1; `per_page=20` sempre.
- [ ] AC2.10.3 Sem resultado → `data: []` e `meta.total = 0`.
- [ ] AC2.10.4 `q` com espaços é normalizado; busca é case-insensitive.

### Fundacionais
- [ ] AC2.F1 Após qualquer operação, `stock_balance == SUM(delta das movimentações)`; `stock:reconcile` detecta divergência forçada e corrige com `--fix`.
- [ ] AC2.F2 Dinheiro persistido/recebido em centavos inteiros.
- [ ] AC2.F3 Movimentação criada às 23:30 em `America/Fortaleza` cai no dia correto do relatório.
- [ ] AC2.F4 `DemoSeeder` popula dados de exemplo; nenhum dado de demo no caminho de produção.
- [ ] AC2.F5 CSV abre no Excel pt-BR com acentos e valores corretos.

## Dependências

- MySQL 8 via Docker Compose (healthcheck).
- PHP 8.2 + Composer; Node 20+.
- Nenhum serviço externo pago.

## Riscos identificados

| Risco | Impacto | Mitigação |
|---|---|---|
| Divergência cache × SUM | Saldo errado | Transação + lock + `stock:reconcile` + teste |
| Concorrência em saída | Saldo negativo | `lockForUpdate` + CHECK no banco + teste paralelo |
| Mutabilidade por acesso direto ao banco | Histórico adulterado | Sem rotas + guard no modelo; acesso direto é risco aceito no MVP |
| Ambiguidade operador × produto (B01) | Retrabalho de política/UI | Spec assume leitura estrita; confirmar no gate |
| Timezone em filtros | Relatório no dia errado | UTC no banco, conversão nas bordas, teste AC2.F3 |
| CSV em Excel | Acentos/colunas quebrados | BOM + `;` + teste manual |

## Dúvidas abertas (para o gate do Maestro)

1. **B01** — Operador pode **criar/editar produto** (sem tocar em preço)? A spec assume
   que **não** (só lê e movimenta), pela 2ª frase da RN2.8.
2. **B02** — Estorno em **produto inativo**: permitir (spec) ou bloquear? Permitir evita
   histórico incorrigível; bloquear é mais conservador.
3. Exclusão de **categoria/fornecedor com produtos**: spec bloqueia (`422`). Alternativa:
   desvincular. Confirma bloqueio?
4. **Usuário**: sem endpoint de exclusão no MVP (preserva `user_id`). Alternativa:
   inativar usuário. Confirma?
