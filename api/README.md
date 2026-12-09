# API — EstoquePro

API Laravel 12 (PHP 8.2) com autenticação por token Sanctum e MySQL 8.

## Rodar

Siga o [README principal](../README.md). Resumo:

```bash
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

- Healthcheck público: `GET /api/health` → `{"status":"ok","db":"ok"}`.
- Seed de demonstração: só em `APP_ENV=local` com `SEED_DEMO=true`.
- Admin fora do seed: `php artisan user:create-admin`.

## Estado

M1 — scaffold e schema inicial. Endpoints de feature (auth, catálogo,
movimentações, relatórios) entram nos próximos milestones. Escopo em
[`.specs/`](../.specs/).
