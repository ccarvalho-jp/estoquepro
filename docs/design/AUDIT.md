# Auditoria visual — EstoquePro

**Escopo:** leitura de `web/src/index.css` e páginas React atuais; não altera o app. Notas estimam a consistência/capacidade visual observável, não conformidade formal. A nota baixa indica prioridade de melhoria.

| Dimensão | Nota | Evidência e leitura | Melhoria |
|---|---:|---|---|
| Consistência de cor | 6 | `web/src/index.css:3-20` define tinta, papel, acento, perigo e âmbar; várias cores repetidas diretamente no restante da folha (`:68-80`, `:108-120`). | Consolidar cores semânticas e estados em tokens. |
| Hierarquia tipográfica | 6 | DM Sans/Manrope com níveis úteis (`index.css:1,27-29`), mas rótulos da tabela viram caixa alta pequena (`:63-64`) e KPIs dominam (`:102-107`). | Reservar números grandes para informação que pede decisão; ampliar legibilidade de metadados. |
| Ritmo de espaçamento | 5 | Valores em rem e escala razoável, mas misturados a medidas avulsas (`index.css:43,52,58,61,88,94`). | Estabelecer uma escala curta e aplicar por contexto. |
| Consistência de componentes | 6 | Botões e badges reutilizáveis (`index.css:67-78`), mas painéis, cards e bordas arredondadas repetem o mesmo molde (`:88,103,127,135`). | Menos caixas; agrupar por divisórias e hierarquia tipográfica. |
| Responsividade | 6 | Breakpoints com tabelas convertidas em cartões e drawer (`index.css:179-236`). No mobile, abas podem alternar entre largura completa e overflow (`:201-205,227-230`), e muitas ações/filtros ficam empilhados. | Priorização móvel por tarefa, alvos confortáveis e evitar rolagem horizontal escondida. |
| Modo escuro | 0 | Não há tokens nem variante escura aparente (`index.css:3-21`). | Não introduzir sem necessidade operacional; se requisitado, tratar todas as superfícies e estados. |
| Movimento | 4 | Transições de controle são breves (`index.css:35,52,71`), mas shimmer infinito em skeletons (`:124-126`). | Remover animação decorativa; manter feedback breve e respeitar movimento reduzido (`:238`). |
| Acessibilidade | 6 | Foco visível global e estilos de erro (`index.css:26,84`); tabelas usam headers semânticos na tela (`DashboardPage.tsx:40-41`, `ProductsPage.tsx:30`). Alvos de controles podem ficar pequenos (`index.css:77,129`); verificar contraste e fluxo de teclado antes da implementação. | Contraste AA medido, foco consistente, labels associados, alvos 44px no toque e confirmação de ação sem ambiguidade. |
| Densidade de informação | 5 | Produtos expõem custo, preço, mínimo, saldo e status em tabela (`ProductsPage.tsx:30`); painel repete métricas antes de alertas e movimentos (`DashboardPage.tsx:32-48`). | Ordenar por saúde, mudança e ação; separar informação de apoio. |
| Acabamento e estados | 6 | Há loading, erro recuperável e vazio em produtos (`ProductsPage.tsx:29`), mensagens de sucesso em operações (`index.css:100`); skeleton usa brilho em loop e confirmação destrutiva é inline (`:124-127`; `ProductsPage.tsx:37-38`). | Feedback de conclusão junto da ação, estados parciais e reversão com contexto explícito. |

## Mode 3 — slop-check

- **Não há gradiente roxo/azul nem glassmorphism** no CSS observado.
- A identidade atual usa um acento teal, mas a marca é quase só bloco de cor geométrico (`index.css:32-33`); funciona, porém não cria uma assinatura própria do estoque.
- “Card para tudo”: KPIs, formulário, vazio e itens móveis compartilham contorno, raio e sombra (`index.css:88,103,127,135,197`). Repetição de cards dilui o peso do alerta.
- `box-shadow` e cantos de 7–14px aplicados a muitos elementos (`index.css:20,46,61,88,103`): acabamento genérico de painel SaaS.
- Skeleton cintilante infinito (`index.css:124-126`) é movimento sem informação adicional.
- Há boa base funcional e estados concretos; o problema principal é a gramática visual uniforme, não a ausência de decoração.

**Limites:** auditoria estática de fonte; sem app rodando, testes de teclado, contraste medido ou inspeção de todas as telas. Notas não substituem validação renderizada.
