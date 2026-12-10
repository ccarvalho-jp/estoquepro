# ROADMAP — EstoquePro

Atualizado em: 2026-12-09
Estratégia: fatias verticais por regra de negócio, teste antes do próximo gate.

## Milestones

| # | Milestone | Entrega | Gate de saída | Estado |
|---|---|---|---|---|
| M0 | Spec | `.specs/` completo, repo público, README inicial | Aprovação do Maestro | **concluído (aprovado em 2026-12-09)** |
| M1 | Scaffold | API + web + MySQL rodando local; README real | `docker compose up`, `php artisan test`, `npm run build` | **concluído em 2026-12-09** |
| M2 | Auth & papéis | Login/logout/me por token, middleware de papel, CRUD de usuários | testes 401/403 | **concluído em 2026-12-09** |
| M3 | Catálogo | Categorias, fornecedores, produtos, SKU, preços, margem, exclusão/inativação, busca 20 | RN2.1, RN2.6, RN2.7, RN2.8, RN2.10 verdes | **concluído em 2026-12-09** |
| M4 | Estoque | Entrada, saída com lock, estorno, imutabilidade, reconciliação | RN2.2, RN2.3, RN2.4 verdes + teste de concorrência | **concluído em 2026-12-09** |
| M5 | Alertas & dashboard | Lista de mínimo + KPIs | RN2.5 verde | **concluído em 2026-12-09** |
| M6 | Relatórios & CSV | 4 relatórios + exportação | RN2.9 + CSV verdes | **concluído em 2026-12-09** |
| M7 | Frontend completo | Telas de auth, catálogo, movimentações, dashboard, relatórios, usuários | fluxo ponta a ponta manual | **concluído em 2026-12-09 (design final)** |
| M8 | Fechamento | Seeders demo, README com print/GIF, revisão final | suíte + revisão do Maestro | **concluído em 2026-12-09** |

## Dependências entre milestones

```
M1 → M2 → M3 → M4 → M5 → M6 → M7 → M8
              └──────────────┘
        (M3 pode começar após M2; M4 exige M3)
```

- M2 depende do scaffold (M1).
- M4 depende do catálogo (M3), pois movimenta produto.
- M5 depende de M4 (saldo real).
- M6 depende de M4/M5.
- M7 consome API dos milestones anteriores; pode começar telas de auth após M2.
- M8 só depois de M7.

## Registro de gates

- **M1 (2026-12-09):** `db` healthy na porta 3308; `GET /api/health` → `{"status":"ok","db":"ok"}`;
  `migrate:fresh --seed` → 12 produtos / 19 movimentos / 0 divergências de saldo;
  `php artisan test` verde; `npm run build` verde; README executável do zero.
- **M1.1 (2026-12-09):** banco `estoquepro_test` criado pelo init do compose; suíte migrada de
  SQLite para MySQL real; smoke de `SELECT VERSION()`/CHECK e health test; README com
  `down -v` documentado.
- **M2 (2026-12-09):** suíte 28 testes / 105 assertions em MySQL; login admin/operador 200;
  sem token 401; operador em `/users` 403; admin 200 (20/página); logout revoga token;
  `npm run build` + lint verdes; E2E de auth 20/20 no Chrome headless.
- **M3 (2026-12-09):** 61 testes / 283 assertions em MySQL; CRUD de categorias,
  fornecedores e produtos; SKU normalizado e único (inclusive inativo), margem com
  confirmação, exclusão/inativação, busca 20 fixo; smoke de API (SKU dup, margem,
  em-uso, 403 operador) e E2E de catálogo 23/23; build/lint verdes.
- **M4 (2026-12-09):** 91 testes / 440 assertions em MySQL; entrada/saída com lock
  (`lockForUpdate`), saldo insuficiente 422 sem escrita, histórico imutável, estorno
  integral/único, `stock:reconcile` (divergência 999→3, exit 1; `--fix` exit 0),
  harness de concorrência 5/5 (1 sucesso + 1 SALDO_INSUFICIENTE, saldo final 3),
  E2E de movimentações 29/29; timestamps UTC corrigidos.
- **M5 (2026-12-09):** 98 testes / 479 assertions; dashboard com KPIs (ativos,
  valor, abaixo do mínimo, hoje no fuso), alertas ativos `<=` mínimo (inclui 0/0,
  inativos fora, déficit desc) e últimos 10 movimentos; query count 7, sem N+1;
  E2E de dashboard 18/18; build/lint verdes; janela de "hoje" corrigida para 00:30.
- **M6 (2026-12-09):** 121 testes / 641 assertions; 4 relatórios JSON + CSV;
  CSV 60/60 checks (BOM, `;`, CRLF, escaping, injection em texto, delta negativo
  intacto); volume 5k/20k com EXPLAIN; E2E de relatórios 28/28; CORS expõe
  `Content-Disposition`; build/lint verdes.
- **M7 funcional / frontend freeze (2026-12-09):** UsersPage admin (T38, sem
  exclusão), build/lint verdes, E2E de usuários 17/17; todas as telas do MVP
  existem.
- **M7 design final (2026-12-09):** design system (tokens, componentes, shell/nav
  responsivo com drawer), revisão de hierarquia e labels; breakpoints
  1440/1024/768/390; acessibilidade AA; 14 screenshots em `docs/screenshots/`;
  build/lint e 121 testes verdes. Aprovado.
- **M8 (2026-12-09):** screenshots commitadas em commit próprio; README final
  (problema, público, features, como rodar, testes, arquitetura, limitações e
  screenshots); `migrate:fresh --seed`; 121 testes/641 assertions; `stock:reconcile`
  sem divergência; build/lint verdes; 14/14 imagens referenciadas e existentes;
  git limpo/sincronizado; sem segredos versionados. Deploy público fica como
  pendência explícita.
- **Pós-M8 — hardening ECC (2026-12-10):** auditorias `security-reviewer`,
  `database-reviewer`, `php-reviewer` e `tdd-guide` (skills ECC) sem quebrar
  comportamento. Corrigidos: login sem throttle (agora 5/15min, 429), headers
  defensivos, CSV em streaming por chunks, wildcards de LIKE literais, FK/204,
  seeders via `config()` com guard local, default de timezone e log de healthcheck.
  Suíte: 129 testes / 681 asserções (+8). Pendências de decisão: expiração de token
  e guarda de último admin. `web/` segue congelado para o backend durante o
  refactor visual.
- **Pós-M8 — redesign “Balcão em Ordem” + review front (2026-12-10):** commits
  `4f8ca6d`, `4037c85`, `f960ae5`, `396e3cc`; review ECC (`code-reviewer`,
  `designer/a11y`, `security-reviewer`) e correções sem alterar o design:
  debounce de relatórios, fan-out paralelo, erros de ação separados, foco em
  diálogo/erros, aria-live, filename CSV sanitizado, 5xx genérico e strict TS.
  E2E funcional 52/52 (API + smoke UI) em banco descartável; screenshots reais
  substituídos em `docs/screenshots/`; `php artisan test` 129/681; build/lint;
  reconcile limpo. Pendências: TTL de token, CSP/localStorage e testes de
  componente no front.

## Fora do roadmap (deferred)

- Deploy público (retomar após M8, decisão do usuário).
- Multi-almoxarifado, estorno parcial, histórico de preços, notificações externas.
- App mobile / leitor de código de barras.
