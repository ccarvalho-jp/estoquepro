# Direção — Balcão em Ordem

## Contrato

- **Propósito:** permitir que uma pequena operação confira saldo, registre entradas e saídas e corrija divergências sem perder tempo nem criar movimentos ambíguos.
- **Público:** administradores que mantêm catálogo e acessos; operadores/estoquistas que repetem conferência e registro ao longo do dia, muitas vezes em tela pequena.
- **Tom:** direto, calmo e concreto. Verbos de ação, unidades explícitas, erros com recuperação. PT-BR sem jargão e sem texto promocional.
- **Detalhe memorável:** uma régua de inventário em cobre/terracota que acompanha níveis de reposição, como marca de conferência feita à mão; aplicada apenas a limiares e déficit, nunca como decoração genérica.
- **Restrições:** aplicativo de operações, não landing page. Informação densa e escaneável, foco AA, teclado, alvos adequados ao toque, estados honestos, sem dependências externas no preview. Fase 1 somente documentos e preview; não editar `web/src` nem `api/`.

## Decisões de hierarquia

O painel abre respondendo, nesta ordem: **está saudável?** (resumo de itens críticos), **o que mudou?** (movimentos recentes), **o que fazer?** (repor agora). Contagens sem unidade ou tendência não ocupam o primeiro plano. A lista de produtos começa por busca e filtro úteis; uma ação primária por tela. Administração fica fora do caminho do estoquista.

Em movimentações, primeiro escolher produto, depois tipo (entrada/saída), quantidade e motivo. Saldo atual e saldo após a operação ficam próximos da confirmação. Estorno é uma ação distinta, identificada como “Estornar movimento”, com referência, justificativa e confirmação que deixa claro que cria um movimento inverso — não apaga o original. Edição de produto e movimentação não compartilham o rótulo “corrigir”.

Relatórios agrupam quatro perguntas em linguagem de trabalho — saldo atual, itens para repor, entradas e saídas — com período visível e exportação ao lado do resultado. Usuários mostram papel e estado, mantendo criar usuário como ação única para administrador.

## Click-path audit mental (propostas para Fase 2)

| Fluxo | Caminho esperado | Risco a evitar / feedback proposto |
|---|---|---|
| Registrar saída | Movimentações → Saída → produto → quantidade → motivo → conferir saldo final → Registrar | Se saldo insuficiente, bloquear antes da confirmação e informar saldo disponível. Sucesso mostra quantidade, produto, novo saldo e link para ver movimento. |
| Estornar | Histórico → movimento específico → Estornar → justificar → confirmar | Não oferecer excluir como sinônimo. Exibir movimento original e efeito inverso; Cancelar não pode apagar formulário sem aviso. Conclusão aponta para o novo movimento. |
| Cadastrar produto | Produtos → Novo produto → campos em ordem de conferência → Salvar | Defaults explícitos (unidade e estoque mínimo conforme regras existentes); erros junto ao campo, preservar entradas; não confundir custo e preço de venda. |
| Repor mínimos | Painel → linha de item abaixo do mínimo → produto → registrar entrada | “Ver produtos” não deve abandonar o alerta sem filtro; manter SKU, saldo e mínimo visíveis durante a decisão. |
| Consultar e exportar | Relatórios → pergunta/aba → intervalo → Aplicar → conferir período e resultado → CSV | Exportação deve corresponder aos filtros aplicados, informar sucesso/erro; não sugerir que trocar aba já exportou. |
| Administrar acesso | Usuários → Novo usuário → papel descrito → salvar | Ações destrutivas separadas da edição; confirmação nomeia a pessoa e o efeito; operador sem permissão recebe caminho de retorno, não botão inerte. |

Esses caminhos são hipóteses de design, não validação de handlers: a Fase 2 deverá rastrear callbacks e estados reais de ponta a ponta, incluindo chamadas assíncronas, erros e cancelamento.

## Estados e evidência

O preview demonstra loading com estrutura estável, vazio com próximo passo, erro recuperável, sucesso em confirmação e dados parciais (registros disponíveis com aviso de parte indisponível). Permissão aparece como limite claro em ação administrativa. Referência para escolhas visuais: `../AUDIT.md` e leitura local de `web/src/index.css`; não houve pesquisa externa nem alegação de teste com operadores.

## Alvos e acabamento

Prévia de fluxo em 390×844, 768×1024 e 1440×900. No mobile, controles de ação têm altura visual aproximada de 44px, tabelas viram linhas empilhadas ou rolagem identificada, sem esconder o dado que orienta a decisão. Foco é sempre visível; campos têm rótulos; cabeçalhos de tabela usam `scope`. Movimento limita-se a feedback de foco/pressão e respeita `prefers-reduced-motion`; não há animação de entrada decorativa.

## Aprovação antes da Fase 2

1. A marca “Balcão em Ordem” e o detalhe da régua terracota combinam com o posicionamento do portfólio?
2. No painel, prioridade para reposição imediata ou atividade recente? A ordem proposta privilegia ação sobre contagem.
3. Estorno deve exigir motivo sempre? O preview assume que sim para reduzir correções sem contexto.
4. O operador precisa acessar relatórios e preço de custo, ou essas informações ficam restritas ao administrador?
5. Em celular, prefere cartões compactos ou tabela com rolagem para listas longas? O protótipo prioriza leitura em cartões.

Fase 2 não começa sem aprovação explícita desta direção.
