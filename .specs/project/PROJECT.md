# PROJECT — EstoquePro

Atualizado em: 2026-12-09
Status: MVP concluído (M8); deploy público pendente

## O que é

Aplicação web de gestão de estoque para pequenos negócios, com catálogo de
produtos, entradas/saídas auditáveis, alerta de estoque mínimo, dashboard e
relatórios exportáveis em CSV.

## Problema real

Pequenos negócios perdem dinheiro por não saber o que têm em estoque, o que está
acabando e o que não vende. Planilhas desatualizadas escondem ruptura, excesso e
capital parado. O custo do erro é venda perdida e compra errada.

## Público e resultado esperado

| Ator | O que espera |
|---|---|
| Administrador | Cadastrar catálogo e usuários, controlar preços e enxergar alertas/relatórios. |
| Operador (estoquista) | Registrar entradas/saídas rápido e consultar saldo sem risco de furo. |
| Dono do negócio (avaliador) | Prova de full-stack: domínio com regra real, consistência transacional e UI utilizável. |

## Objetivos mensuráveis

1. As 10 regras RN2.1–RN2.10 têm teste automatizado e critério de aceite verificável.
2. Saldo nunca fica negativo mesmo com saídas concorrentes (teste de concorrência).
3. Saldo cache reconciliável com `SUM(movimentações)` por comando, com detecção de divergência.
4. Fluxo ponta a ponta local: login → produto → entrada → saída → alerta → relatório → CSV.
5. README permite outra pessoa rodar o projeto do zero sem o autor.

## Escopo do MVP

- Autenticação por token com papéis `admin` e `operador`.
- CRUD de usuários (admin), categorias, fornecedores e produtos.
- Entradas e saídas com validação de saldo, motivo e usuário responsável.
- Estorno por movimentação inversa; histórico imutável.
- Alerta de estoque mínimo e dashboard.
- 4 relatórios (posição, movimentações por período, abaixo do mínimo, mais saídas no mês) + CSV.
- Busca por nome/SKU/categoria e paginação fixa de 20.
- Seeders de demonstração separados do código de produção.

## Não-objetivos (MVP)

- Deploy público (adiado por decisão de 2026-12-09; local + README).
- Multiusuário colaborativo por loja, multi-almoxarifado, transferência entre depósitos.
- Notificações por e-mail/WhatsApp, leitor de código de barras, app mobile.
- Edição/apagamento de movimentações, estorno parcial, histórico de preços.
- Integração fiscal/ERP.

## Restrições de arquitetura (não negociáveis)

- Monorepo: `api/` (Laravel 12, PHP 8.2, Sanctum) + `web/` (React + Vite + TS) + MySQL 8 via Docker Compose.
- Dinheiro em **centavos (int)**; quantidades **inteiras**; nunca float para dinheiro.
- Saldo = `SUM(movimentações)` como fonte da verdade + coluna cache `products.stock_balance`,
  atualizada na mesma transação com `lockForUpdate`; comando/teste de reconciliação.
- Movimentações imutáveis: sem update/delete para ninguém; correção só por estorno
  (movimentação inversa referenciando a original, motivo obrigatório).
- Margem abaixo do custo exige confirmação do admin registrada (quem/quando).
- Produto com movimentação não é excluído, só inativado.
- Operador não altera preço nem gerencia usuários.
- Timezone configurável (`APP_TIMEZONE`, padrão `America/Fortaleza`).
- Nada de dado de teste fixo no código: seeders/factories separados.

## Stack

Laravel 12 · PHP 8.2 · Sanctum · MySQL 8 · React 18/19 · Vite · TypeScript ·
Docker Compose. Sem dependência de serviço externo pago.

## Links

- Regras de negócio (fonte de verdade): `docs/regras-de-negocio.md` no workspace de coordenação.
- Coordenação: `docs/COORDENACAO.md`.
- Spec do MVP: `.specs/features/mvp/spec.md`.
- Design/arquitetura: `.specs/features/mvp/design.md`.
- Tarefas: `.specs/features/mvp/tasks.md`.

## Critério de sucesso do projeto (Definition of Done)

- [x] RN2.1–RN2.10 implementadas e cobertas por testes verdes.
- [x] Suíte completa passando (`php artisan test`, `npm run build` e lint).
- [x] Seeders de demonstração funcionando, separados do código.
- [x] README com problema, stack, como rodar, decisões e screenshots.
- [x] Histórico de commits convencionais, pequeno e legível.
- [x] Deploy explicitamente pendente (fora do escopo imediato).
