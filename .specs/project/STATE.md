# STATE — EstoquePro

Atualizado em: 2026-12-10
Fase: pós-M8 — hardening ECC de backend; redesign “Balcão em Ordem” revisado e E2E final concluído

## Decisões técnicas

| Data | Decisão | Justificativa | Trade-off | Revisar em |
|---|---|---|---|---|
| 2026-12-09 | Monorepo `api/` (Laravel 12 + Sanctum) + `web/` (React + Vite + TS) + MySQL 8 via Compose | Um repo, dois deploys possíveis, stack do portfólio | Acoplamento de versões no mesmo repo | M1 |
| 2026-12-09 | Dinheiro em centavos (`int`), quantidades `int` | Elimina erro de float em preço/saldo | Conversão na borda (UI/CSV) | M3 |
| 2026-12-09 | Saldo = `SUM(movimentações)` + cache `stock_balance` transacional com `lockForUpdate` | Consulta rápida sem perder auditabilidade | Duas fontes que podem divergir → comando de reconciliação | M4 |
| 2026-12-09 | Movimentações imutáveis; correção via estorno inverso referenciando a original | RN2.4 e auditoria | Sem correção parcial no MVP | M4 |
| 2026-12-09 | Estorno integral (quantidade = original), sem estorno de estorno | Simplicidade e rastreabilidade de 1 nível | Correção parcial exige novo movimento | M4 |
| 2026-12-09 | Margem abaixo do custo exige `confirm_below_cost` + registro `below_cost_confirmed_by/at` | RN2.6 com rastro de quem confirmou | Só guarda a confirmação vigente, não histórico completo | M3 |
| 2026-12-09 | Produto com movimentação: só inativação (`is_active=false`); exclusão física só sem movimentações | RN2.7 | Inativos permanecem no banco | M3 |
| 2026-12-09 | Produto inativo: bloqueia movimento novo, mas permite estorno | Corrigir histórico sem reabrir operação | Regra não explícita na RN2; validar com Maestro | M4 |
| 2026-12-09 | Operador: leitura de catálogo/relatórios + movimentos; sem criar/editar/excluir produto | Leitura estrita da 2ª frase da RN2.8 | Pode ser restritivo demais; validar com Maestro | M3 |
| 2026-12-09 | Relatório "mais saídas no mês" usa saídas líquidas (desconta estornos de saída) | Evita inflar demanda com movimento cancelado | Divergente de "bruto"; documentado na spec | M6 |
| 2026-12-09 | CSV: `;`, UTF-8 com BOM, CRLF, dinheiro com vírgula | Abre corretamente no Excel pt-BR | Não é CSV "puro" com vírgula | M6 |
| 2026-12-09 | Timezone `America/Fortaleza` configurável; timestamps em UTC, conversão nas bordas | Filtros de relatório e exibição coerentes | Cuidado extra em queries de período | M1 |
| 2026-12-09 | Deploy adiado; local + README | Decisão do usuário | Sem link público por enquanto | pós-M8 |
| 2026-12-09 | `DB_PORT=3308` no compose/.env examples locais | MySQL do host ocupa a 3306 | Porta não padrão no ambiente local | se a 3306 liberar |
| 2026-12-09 | Gate: operador **não** cria/edita produto; só lê catálogo e movimenta | Resposta B01 do Maestro | Menos autonomia ao operador | M3 |
| 2026-12-09 | Gate: estorno em produto inativo permitido (com motivo e validação de saldo) | Resposta B02 do Maestro | Histórico corrigível sem reabrir operação | M4 |
| 2026-12-09 | Gate: categoria/fornecedor em uso não exclui; usuário sem exclusão/inativação | Respostas B03/B04 | Mais restritivo, preserva histórico | M3 |
| 2026-12-09 | Suíte roda em MySQL real (`estoquepro_test`), não SQLite | Exercita CHECK, `lockForUpdate` e colação | Exige container/volume recriável | — |
| 2026-12-09 | Conexão MySQL com `DB_TIMEZONE=-03:00` (fuso da app) | `TIMESTAMP` armazena UTC e filtros de período usam hora local | Se `APP_TIMEZONE` mudar, ajustar `DB_TIMEZONE` | M6 |
| 2026-12-09 | Alerta de mínimo calculado na query (ativo e saldo<=mínimo), sem flag | Nunca diverge do saldo | Custo de agregação por request | — |
| 2026-12-09 | CSV: BOM/`;`/CRLF e sanitização de fórmula só em texto | Evita formula injection sem quebrar delta negativo | Prefixo `'` altera texto exportado | — |
| 2026-12-09 | Design system responsivo próprio (tokens/componentes, drawer mobile) | Consistência visual e acessibilidade AA | Manutenção local do sistema de design | — |
| 2026-12-09 | Screenshots finais em `docs/screenshots/` (14 PNGs) | Prova visual e portfólio | Peso no repositório | — |
| 2026-12-10 | Login com rate limit 5/15min por e-mail+IP | Mitiga brute force/credential stuffing | Usuário legítimo pode esperar 15min após 5 falhas | — |
| 2026-12-10 | Headers defensivos globais (nosniff/frame/referrer; HSTS em HTTPS) | Reduz sniffing/clickjacking | Nenhum no MVP | — |
| 2026-12-10 | CSV em streaming por chunks de 500 (eager por chunk) | Evita buffer do arquivo inteiro em memória | Offset pagination em bases muito grandes | — |
| 2026-12-10 | Seeders leem `config('demo.*')` e `DemoSeeder` tem guard `local` | Funciona com `config:cache` e impede demo em produção | Duplicação mínima de config | — |
| 2026-12-10 | `APP_TIMEZONE` default `America/Fortaleza` | Alinha spec/deploy sem `.env` | Exige `DB_TIMEZONE` coerente | — |
| 2026-12-10 | Front: debounce na busca de relatórios, fan-out paralelo de páginas, erros de ação separados e `strict` TS | Corrige review React/perf sem mudar o design | Um commit de front maior | — |
| 2026-12-10 | Front: foco em diálogo/erros, aria-live, filename CSV sanitizado e 5xx genérico | A11y/segurança sem alterar layout/tipografia/cores | Pequenas mudanças de comportamento | — |

## Bloqueios ativos

| ID | Bloqueio | Impacto | Responsável | Status |
|---|---|---|---|---|
| B01 | Operador pode criar/editar produto? | — | Maestro/João | Resolvido: não (gate 2026-12-09) |
| B02 | Estorno em produto inativo? | — | Maestro/João | Resolvido: permitido (gate 2026-12-09) |
| B03 | Deploy público adiado | README sem link de deploy | João | Resolvido (adiado) |
| B04 | Exclusão/inativação de usuário | — | Maestro/João | Resolvido: fora do MVP (gate 2026-12-09) |
| B05 | Expiração de tokens Sanctum (`expiration=null` hoje) | Token vazado vale para sempre | Maestro/João | Aberto — decisão de produto |
| B06 | Guarda de "último admin" ao editar usuários | Risco de lockout do admin | Maestro/João | Aberto — decisão de produto |

## Lições aprendidas

- 2026-12-09 — O PDF original está desatualizado em RN1.2/RN1.3; sempre usar `docs/regras-de-negocio.md`.
- 2026-12-09 — Não começar feature antes do gate de spec do Maestro.
- 2026-12-09 — API pura: `redirectGuestsTo(null)` + envelope JSON; sem isso, requisição sem
  `Accept` retornava 500 em vez de 401.
- 2026-12-09 — Parser BRL: `1.234` é milhar (123400 centavos), não decimal; o teste do
  navegador não pegava esse caso, por isso o parser ganhou regra explícita.
- 2026-12-09 — Timestamps locais rotulados como UTC causavam janela de 3h nos relatórios;
  teste de movimentação às 00:30 no fuso da app cobre a regressão.
- 2026-12-10 — Auditoria ECC (security/DB/PHP/TDD): login sem throttle, CSV bufferizado,
  LIKE com wildcards e seeders via `env()` eram os riscos reais; corrigidos com testes.
  Pendências de produto: expiração de token e guarda de último admin.

## Deferred ideas

- Estorno parcial — motivo: complexidade de saldo/auditoria; MVP usa estorno integral.
- Histórico completo de preços — motivo: RN2.6 pede só confirmação vigente; v2.
- Multi-almoxarifado — motivo: fora do MVP.
- Soft delete de produto — motivo: regra permite exclusão física sem movimentações; inativação cobre o resto.
- Deploy público — motivo: decisão de adiar.

## Preferências do operador

- Português brasileiro, respostas diretas, sem bajulação.
- Commits convencionais, pequenos, desde o primeiro dia.
- Qualidade primeiro, sem prazo; nada de dado de teste fixo no código.
- README sempre refletindo o estado real (não prometer o que não existe).

## Sessão atual

**Última atividade:** 2026-12-09
**Feature em progresso:** nenhuma — redesign “Balcão em Ordem” revisado; E2E front 52/52 concluído
**Próxima ação:** deploy público (pendência) ou próximo projeto da fila (SciWrite) conforme o Maestro. Não iniciar SciWrite/Foco sem ordem.
**Contexto a carregar:** `PROJECT.md`, `ROADMAP.md`, `STATE.md`, `README.md`, `docs/SKILLS.md`.
**Contexto a carregar:** `PROJECT.md`, `ROADMAP.md`, `features/mvp/spec.md`, `features/mvp/tasks.md`.
