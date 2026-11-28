# Rămas

Aplicație de buget personal: Laravel (API `/api/v1` + SPA) și React + TypeScript în `resources/js`.
Documentația proiectului: [`docs/README.md`](docs/README.md). Regulile de lucru: [`CLAUDE.md`](CLAUDE.md).

## Cerințe

- PHP 8.3+ cu extensiile `pdo_pgsql`, `mbstring`, `intl`
- Composer 2
- Node 24+ și npm
- PostgreSQL 16+ (din M1 pasul 2 vine prin `docker compose up`)

## Rulare locală

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate
php artisan migrate
```

În două terminale:

```bash
php artisan serve   # http://localhost:8000
npm run dev         # Vite, cu hot reload
```

> Până la M1 pasul 2 (Docker), poți folosi local SQLite: în `.env` pui `DB_CONNECTION=sqlite`,
> ștergi celelalte `DB_*`, creezi `database/database.sqlite` și rulezi `php artisan migrate`.
> E doar o soluție temporară pentru `php artisan serve`; testele (`composer test`) rulează mereu pe Postgres.

## Comenzi standard

| Comandă | Ce face |
|---|---|
| `composer lint` | Pint, în modul check (`composer format` repară) |
| `composer stan` | Larastan |
| `composer test` | Pest |
| `npm run typecheck` | `tsc --noEmit` |
| `npm run lint` | ESLint |
| `npm run test` | Vitest |
| `npm run build` | build-ul de producție Vite |

Testele Pest folosesc Postgres (baza `ramas_test`, utilizator `ramas` / `ramas`, vezi `phpunit.xml`).

## Rutare

- `/api/*`: API JSON. O rută necunoscută întoarce `404` cu `{ "message": "...", "errors": {} }`.
- `/up`: health check.
- Orice altă cale servește SPA-ul React (`resources/views/app.blade.php`).
