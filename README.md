# EstoquePro

Sistema de gestão de estoque para pequenos negócios: saber o que tem, o que está
acabando e o que não vende — sem planilha e sem perder dinheiro.

## Problema

Pequenos negócios perdem dinheiro porque não sabem o que está em estoque, o que
está próximo do fim e quais produtos não giram. O EstoquePro centraliza catálogo,
movimentações e alertas em um painel simples.

## Stack

- **API:** Laravel 12 · PHP 8.2 · Laravel Sanctum (tokens)
- **Web:** React + Vite + TypeScript
- **Banco:** MySQL 8
- **Ambiente local:** Docker Compose (MySQL) + `api/` + `web/`

## Como rodar (local)

> Placeholders — preenchidos no gate de scaffold, quando `api/` e `web/` existirem.

```bash
# 1. Banco
docker compose up -d db

# 2. API
cd api
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

# 3. Web
cd web
cp .env.example .env
npm install
npm run dev
```

Variáveis principais: `APP_TIMEZONE` (padrão `America/Fortaleza`),
`DB_*`, `SANCTUM_STATEFUL_DOMAINS`/`FRONTEND_URL`.

## Papéis

- **Administrador:** usuários, produtos, categorias, fornecedores, preços.
- **Operador:** registra entradas/saídas e consulta estoque e relatórios.

## Status

Fase de especificação. Nenhuma feature implementada ainda. A fonte de verdade do
escopo está em [`.specs/`](.specs/):

- [`.specs/project/PROJECT.md`](.specs/project/PROJECT.md)
- [`.specs/project/ROADMAP.md`](.specs/project/ROADMAP.md)
- [`.specs/features/mvp/spec.md`](.specs/features/mvp/spec.md)
- [`.specs/features/mvp/design.md`](.specs/features/mvp/design.md)
- [`.specs/features/mvp/tasks.md`](.specs/features/mvp/tasks.md)

Regras de negócio originais (RN2.1–RN2.10) em
[`docs/regras-de-negocio.md`](../docs/regras-de-negocio.md) do workspace de
coordenação (fora do repo).

## Deploy

Adiado por decisão de 2026-12-09: por ora, execução local documentada aqui.
