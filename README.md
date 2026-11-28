# Rămas

Aplicație de buget personal: Laravel (API `/api/v1` + SPA) și React + TypeScript în `resources/js`.
Documentația proiectului: [`docs/README.md`](docs/README.md). Regulile de lucru: [`CLAUDE.md`](CLAUDE.md).

## Cerințe

- Docker (cu Compose v2)
- Pentru lucrul zilnic, pe host: PHP 8.3+ (cu `pdo_pgsql`, `mbstring`), Composer 2, Node 24+ și npm

## Prima pornire

```bash
cp .env.example .env
composer install
npm ci
php artisan key:generate
```

## Mediul local cu Docker

`docker compose up` pornește trei servicii:

| Serviciu | Ce e | Adresă |
|---|---|---|
| `app` | imaginea de producție (același `Dockerfile` ca pe Render): build Vite, cache-uri Laravel, migrații rulate automat la pornire | http://localhost:8000 |
| `postgres` | PostgreSQL 17; bazele `ramas` (aplicația) și `ramas_test` (Pest) | `localhost:5432`, utilizator `ramas` / `ramas` |
| `mailpit` | captează emailurile trimise | http://localhost:8025 (SMTP pe `1025`) |

`app` citește `APP_KEY` și restul valorilor din `.env`; conexiunea la baza de date și la Mailpit e fixată în `docker-compose.yml`.
După modificări de cod, imaginea se reconstruiește cu `docker compose up --build`.

## Lucru zilnic (hot reload)

```bash
docker compose up -d postgres mailpit
php artisan migrate
php artisan serve   # http://localhost:8000 (oprește întâi serviciul app, care folosește același port)
npm run dev         # Vite, cu hot reload
```

Cu `.env` din `.env.example`, aplicația de pe host folosește Postgres-ul și Mailpit-ul din compose.

## Imaginea de producție

- stage `assets` (Node): `npm ci` + `npm run build`; Node și `node_modules` nu ajung în imaginea finală;
- stage `production` (`serversideup/php`, PHP-FPM + Nginx): `composer install --no-dev --optimize-autoloader`;
- la pornire (`docker/entrypoint.d/60-ramas-laravel.sh`): `config:cache`, `route:cache`, `view:cache`, `migrate --force` (cu reîncercări);
- ascultă pe `$PORT` (implicit `8080`); logurile merg pe `stderr`; health check pe `/up`.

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
