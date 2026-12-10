# Relatório de usabilidade — EstoquePro (redesign “Balcão em Ordem”)

**Data:** 2026-12-10 · **Escopo:** SPA (`web/`) após o redesign + hardening do front.
**Método:** auditoria heurística, *click-path audit*, inspeção de tokens/estilos, QA renderizado (390/768/1440) e suíte E2E da UI. **Sem teste moderado com usuários reais** — ver *Limitações*.

---

## 1. Resumo executivo

O EstoquePro é um app **operacional**, não uma landing page. O usuário entra para responder três perguntas e sair: *o estoque está saudável?*, *o que mudou?* e *o que fazer agora?*. O redesign removeu a gramática genérica de “painel SaaS” (cards iguais, caixa alta em rótulos, acento teal decorativo, skeleton cintilante) e adotou a direção **“Balcão em Ordem”**: papel quente, verde-floresta como cor de trabalho e **cobre/terracota como assinatura de limiar** (a “régua de inventário” só aparece em mínimos e déficit).

Resultado observável:
- Telas densas e escaneáveis, com **uma ação primária por tela**.
- Fluxos destrutivos e de correção (exclusão, estorno) **distintos e reversíveis por natureza** — estorno cria movimento inverso, nunca apaga o original.
- Estados honestos (carregando, vazio, erro, parcial, permissão) e foco visível em todas as telas.
- **52/52 verificações E2E** da UI e **129 testes** de API sustentando os fluxos cobertos por este relatório.

---

## 2. Público e tarefas

| Persona | O que faz no app | Frequência |
|---|---|---|
| **Administrador** | Mantém catálogo, acessos, custos/margens, relatórios e exportações | Diária/semanal |
| **Operador / estoquista** | Confere saldo, registra entradas e saídas, corrige divergências — muitas vezes no celular | Repetida ao longo do dia |

Tarefas-chave priorizadas: **registrar saída** (com saldo insuficiente), **estornar movimento**, **cadastrar/editar produto** (SKU, custo × preço, mínimo), **repor mínimos**, **consultar/exportar relatório**, **administrar acesso**.

---

## 3. Método

1. **Auditoria heurística (Nielsen, 10 heurísticas)** sobre as telas renderizadas.
2. **`slop-check` (mode 3)** — varredura de padrões “AI/design genérico” (gradientes, glassmorphism, card-para-tudo, animação sem informação). Base em `docs/design/AUDIT.md`.
3. **Click-path audit** — cada botão rastreado até o estado final pretendido (não só “o handler existe”). Base em `docs/design/DIRECTION.md`.
4. **Inspeção de tokens** — cores, tipografia, espaçamento, raios, sombras e movimento consolidados em `docs/design/design-tokens.json`.
5. **Acessibilidade** — revisão de foco, rótulos, `scope` de tabela, alvos de toque, contraste de tokens, `prefers-reduced-motion`.
6. **QA renderizado** — capturas reais em **390×844**, **768×1024** e **1440×900**, com dados da demo semeada.
7. **E2E** — 52 verificações de UI (login, catálogo, movimentações/estorno, relatórios/CSV, usuários, 404).

---

## 4. Direção: princípios de “Balcão em Ordem”

- **Ação antes de contagem.** O que pede decisão (repor, corrigir) fica no primeiro plano; métricas de contexto vêm depois.
- **Uma gramática, não decoração.** A régua terracota marca **limiar** — se vira enfeite em toda tela, perde o significado.
- **Linguagem de trabalho.** “Saldo”, “repor”, “entrada/saída”, “estornar”; sem jargão e sem texto promocional.
- **Erro com saída.** Toda falha diz o que aconteceu e como voltar; nada de becos sem saída.
- **Correção não apaga história.** Divergência se conserta com movimento inverso rastreável.

---

## 5. Avaliação heurística (Nielsen)

| # | Heurística | Status | Evidência no EstoquePro | Resíduo |
|---|---|---|---|---|
| 1 | Visibilidade do status | **Forte** | `loading` com estrutura estável, `vazio` com próximo passo, `erro` recuperável, `sucesso` junto da ação | Feedback de sucesso some por timer — garantir leitura por leitor de tela (`aria-live`) |
| 2 | Mundo real | **Forte** | Saldo, mínimo, déficit, “repor agora”; unidades e valores explícitos; PT-BR | Locale/moeda hardcoded em `pt-BR`/BRL |
| 3 | Controle e liberdade | **Forte** | Cancelar não apaga entrada sem aviso; estorno é ação própria; drawer/fechável; 404 com retorno | — |
| 4 | Consistência e padrões | **Forte** | Tokens únicos de cor/tipo/espaço; componentes reutilizados; uma ação primária por tela | — |
| 5 | Prevenção de erros | **Forte** | Saldo insuficiente bloqueado **antes** de confirmar; SKU normalizado/único; margem abaixo do custo exige confirmação registrada; estorno exige motivo; operador não vê ações destrutivas | Teto de “abaixo do mínimo” no dashboard não é limitado (ver §12) |
| 6 | Reconhecer > lembrar | **Forte** | Busca + filtros persistentes na URL; SKU/saldo/mínimo visíveis na decisão; período visível no relatório; defaults explícitos no formulário | — |
| 7 | Flexibilidade e eficiência | **Bom** | Filtros, paginação, relatórios por pergunta; densidade adequada ao balcão | Sem atalhos de teclado dedicados (ex.: `Enter` para salvar consiste, mas não há atalhos globais) |
| 8 | Estética e minimalismo | **Forte** | Fim do “card-para-tudo”, sem caixa alta em rótulos, sem skeleton cintilante; cobre só em limiar | — |
| 9 | Recuperação de erros | **Forte** | Mensagens específicas por operação; estado parcial visível; estorno referencia o movimento original | — |
| 10 | Ajuda e documentação | **Bom** | README com fluxos, estados vazios autoexplicativos, taxonomia consistente | Falta ajuda em contexto (tooltip/tour) — não prioritário para operador recorrente |

**Leitura:** o redesign resolveu o problema central apontado na auditoria — a **gramática visual uniforme** que diluía o alerta. O que resta é acabamento (atalhos, i18n) e cobertura de teste de front, não falha de usabilidade conhecida.

---

## 6. Decisões por tela

### Login
Tela de propósito único, sem marketing: campos rotulados, erro claro e sem vazar existência de conta. Redireciona ao app no sucesso. `autocomplete` correto para gerenciadores de senha.

### Painel (Dashboard)
Abre respondendo na ordem **saúde → mudança → ação**: KPIs de contexto, **“O que precisa de reposição”** (ordenada por déficit, com a régua terracota no limiar) e movimentos recentes. O que pede ação vem antes do que só informa.

### Produtos
Busca e filtros primeiro; tabela densa com custo, preço, mínimo, saldo e status. Ações por linha em menu (editar, inativar/reativar, excluir *se* não houver movimentações). SKU duplicado e exclusão bloqueada informam **o motivo**, não só “erro”.

### Formulário de produto
Campos em ordem de conferência; **custo e preço de venda não se confundem**; margem abaixo do custo avisa e pede confirmação; validação inline preserva o que foi digitado.

### Movimentações e estorno
Fluxo: produto → tipo → quantidade → motivo → **saldo atual e saldo resultante** perto da confirmação. Saída com saldo insuficiente é barrada antes do envio. Estorno é ação separada, rotulada como **“Estornar movimento”**, com referência ao original e justificativa — e deixa explícito que cria um movimento inverso. Movimento já estornado não oferece segundo estorno.

### Relatórios e CSV
Quatro perguntas em linguagem de trabalho (posição, abaixo do mínimo, movimentações por período, mais saídas). Período visível, exportação **ao lado do resultado** e coerente com os filtros aplicados (CSV completo, não só a página).

### Usuários e 404
Gestão exclusiva do admin, com papel e estado visíveis; sem exclusão no MVP. Operador que tenta rota administrativa recebe **limite claro e caminho de volta**, não botão inerte. Página 404 com retorno ao app.

---

## 7. Fluxos críticos e guardas (click-path)

| Fluxo | Caminho | Guarda de usabilidade |
|---|---|---|
| Registrar saída | Movimentações → Saída → produto → qtd → motivo → conferir saldo → Registrar | Bloqueio de saldo insuficiente antes de confirmar; sucesso mostra quantidade, produto e novo saldo |
| Estornar | Histórico → movimento → Estornar → justificar → confirmar | Nunca “excluir”; mostra original e efeito inverso; não estorna o que já foi estornado |
| Cadastrar produto | Produtos → Novo → conferir → Salvar | Defaults explícitos; erros por campo; preserva entrada |
| Repor mínimos | Painel → item abaixo do mínimo → produto → entrada | Mantém SKU, saldo e mínimo visíveis durante a decisão |
| Consultar/exportar | Relatórios → pergunta → intervalo → Aplicar → CSV | Exportação corresponde aos filtros e informa sucesso/erro |
| Administrar acesso | Usuários → Novo → papel → salvar | Ações destrutivas separadas; operador sem permissão é redirecionado com clareza |

---

## 8. Acessibilidade

- **Foco visível** consistente (anel de foco global); ordem de foco segue a ordem visual.
- **Rótulos** associados a campos; erros ligados ao campo, não só ao topo.
- **Tabelas** com cabeçalhos semânticos (`scope`).
- **Alvos de toque** dimensionados para uso no balcão (~44px nas ações de mobile).
- **Movimento** limitado a feedback de foco/pressão; **`prefers-reduced-motion` respeitado**.
- **Estados** anunciáveis (feedback de sucesso/erro) — verificar `aria-live` no polimento contínuo.
- Doc de referência: `docs/design/AUDIT.md` (dimensão Acessibilidade) e tokens.

> Meta declarada: **WCAG 2.2 AA** no que é operável por teclado/leitor de tela. Auditar com `axe` no CI é o próximo passo (§13).

---

## 9. Responsividade

Prévia em **390×844**, **768×1024** e **1440×900**:
- Desktop: shell com **sidebar de 256px**; conteúdo denso.
- Mobile: sidebar vira **drawer**; tabelas viram **linhas empilhadas/cards**; sem rolagem horizontal escondida; ação primária acessível com o polegar.

---

## 10. Estados e feedback

| Estado | Tratamento |
|---|---|
| Carregando | Estrutura estável (sem salto de layout), sem animação decorativa |
| Vazio | Explica o vazio e oferece o **próximo passo** |
| Erro | Recuperável: mensagem específica + ação de tentar novamente |
| Parcial | Mostra o que veio, avisa o que faltou |
| Permissão | Limite claro + caminho de retorno |
| Sucesso | Confirmação **junto da ação** que a produziu |

---

## 11. Antes × depois

A auditoria original (`docs/design/AUDIT.md`) apontava notas baixas em **ritmo de espaçamento (5)**, **densidade (5)**, **movimento (4)** e **modo escuro (0, fora de escopo)**, além de “card-para-tudo” e caixa alta em rótulos. O redesign endereçou:

| Antes | Depois |
|---|---|
| Muitas caixas com mesmo raio/sombra | Agrupamento por divisórias e hierarquia tipográfica |
| Rótulos em caixa alta pequena | Texto em caixa normal, legível em metadado |
| Acento teal genérico | Verde-floresta de trabalho + cobre **só** em limiar |
| Skeleton cintilante infinito | Sem animação decorativa; feedback breve |
| KPIs dominando o topo | Ação (repor) antes de contagem |
| Tabela → cards no mobile sem prioridade | Cartões compactos com ação e dado de decisão visíveis |

---

## 12. Evidências

- **E2E:** 52/52 verificações de UI (login, catálogo, movimentações/estorno, relatórios/CSV, usuários, 404). Log em `docs/` do processo.
- **API:** `php artisan test` → **129 testes / 681 asserções**.
- **Front:** `npm run build` e `npm run lint` verdes; **TypeScript strict**.
- **Consistência:** `php artisan stock:reconcile` sem divergência.
- **Prints reais:** `docs/screenshots/` (1440×900 desktop, 390×844 mobile, drawer, ações, formulário, login), capturados em viewport com dados da demo oficial.

---

## 13. Limitações e próximos passos

**Limitações honestas**
- Não houve **teste moderado com operadores reais**; as conclusões vêm de heurística, click-path e QA renderizado — não de métricas de tarefa com usuários.
- **Sem testes de componente/unidade no front** (sem framework de teste instalado), então regressões finas de UI dependem do E2E.
- **Decisões de produto pendentes:** TTL de token Sanctum e CSP/cookie `httpOnly`.
- “Abaixo do mínimo” no painel não tem teto — com catálogo muito grande, a lista precisa de paginação/limite.
- Locale/moeda fixos em `pt-BR`/BRL; modo escuro fora de escopo declarado.

**Roadmap sugerido**
1. `axe` no CI + smoke de acessibilidade por rota.
2. Vitest + React Testing Library para componentes críticos (formulário, tabela, estados).
3. Teste moderado com 5 operadores (registrar saída e estornar) medindo tempo e erro.
4. Limite/paginação em “abaixo do mínimo”.
5. Formalizar TTL de token e política de cookie/CSP antes do deploy.

---

*Relatório produzido a partir de artefatos do próprio repositório (`docs/design/`, E2E e capturas). Sem alegação de validação com usuários externos.*
