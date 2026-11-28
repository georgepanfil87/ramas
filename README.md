# Rămas

Aplicație de buget personal: Laravel (API `/api/v1` + SPA) și React + TypeScript în `resources/js`.
Documentația proiectului: [`docs/README.md`](docs/README.md). Regulile de lucru: [`CLAUDE.md`](CLAUDE.md).

## Cerințe

- Docker (cu Compose v2)
- Pentru lucrul zilnic, pe host: PHP 8.4+ (cu `pdo_pgsql`, `mbstring`), Composer 2, Node 24+ și npm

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

`app` citește `APP_KEY` și restul valorilor din `.env`; numele aplicației, limba (`ro`), baza de date și Mailpit sunt fixate în `docker-compose.yml`.
Emailurile trimise de aplicație (verificare, resetare parolă) apar în Mailpit, la http://localhost:8025.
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

## Deploy pe Render + Neon

Producția e branch-ul `main`: după configurarea de mai jos, fiecare merge în `main` face deploy automat.
Configurația serviciului e în `render.yaml` (Blueprint). Ai nevoie de conturi pe [Neon](https://neon.tech) și [Render](https://render.com), plus repo-ul pe GitHub.

> Fă întâi merge în `main` la branch-ul care conține `render.yaml`: Render citește Blueprint-ul din `main`.

### 1. Baza de date pe Neon

1. În Neon: **New project**. Nume: `ramas`; versiunea Postgres: 17; regiune: **AWS Europe Central 1 (Frankfurt)**.
2. Pe pagina proiectului: **Connect**. Activează **Connection pooling** (host-ul conține `-pooler`).
3. Copiază connection string-ul. Trebuie să arate așa și să conțină `sslmode=require`:
   ```
   postgresql://<user>:<parolă>@ep-xxxx-pooler.eu-central-1.aws.neon.tech/<baza>?sslmode=require
   ```
   Dacă se termină și cu `&channel_binding=require`, poate rămâne (aplicația îl ignoră). Acesta e `DB_URL`.

### 2. Cheia aplicației

Local, în folderul proiectului:

```bash
php artisan key:generate --show
```

Copiază tot rezultatul, inclusiv prefixul `base64:`. Acesta e `APP_KEY`. Nu-l comite și nu-l refolosi în alte medii.

### 3. Serviciul pe Render

1. În Render: **New → Blueprint**, conectează repo-ul de pe GitHub și alege branch-ul `main`.
2. Render citește `render.yaml` și afișează serviciul `ramas` (Docker, Frankfurt, plan Free). Îți cere valorile marcate secrete:

   | Variabilă | Ce pui |
   |---|---|
   | `APP_KEY` | valoarea de la pasul 2 |
   | `DB_URL` | connection string-ul pooled de la pasul 1 |
   | `SESSION_DOMAIN`, `SANCTUM_STATEFUL_DOMAINS` | lași gol: pe `*.onrender.com` cookie-ul rămâne pe domeniul serviciului, iar Sanctum folosește automat adresa aplicației. Le completezi doar pentru un domeniu propriu |
   | `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | datele furnizorului SMTP. Fără ele, emailurile de verificare și de resetare nu pleacă: conturile se creează, iar după ce configurezi SMTP-ul utilizatorul cere un link nou din ecranul „Verifică-ți emailul” (eroarea apare în Logs ca `mail.transport_failed`) |

   Restul variabilelor au valori fixe în `render.yaml`. Emailul folosește SMTP cu TLS implicit (`MAIL_SCHEME=smtps`, portul `465`); dacă furnizorul tău cere alt port, îl schimbi în **Environment**. `APP_URL` nu trebuie setat: aplicația folosește automat adresa
   `https://<serviciu>.onrender.com` (`RENDER_EXTERNAL_URL`). Îl adaugi în **Environment** doar dacă pui un domeniu propriu.
3. **Apply**. Primul build durează câteva minute.

### 4. Verificare

1. În Render, la serviciu → **Logs**: apar `Configuration cached`, `Routes cached`, apoi migrațiile cu `DONE`.
   Health check-ul pe `/up` trebuie să devină verde.
2. Deschide `https://<serviciu>.onrender.com`: apare pagina Rămas.
3. În Neon → **Tables**: există tabelele `migrations`, `users`, `sessions`, `cache`, `jobs`.

### Dacă nu merge

- **`ramas: migrate failed after 10 attempts`** în loguri: `DB_URL` e greșit (utilizator, parolă, host sau baza de date) ori proiectul Neon nu e pornit. Mesajul de deasupra arată eroarea exactă. Corectează `DB_URL` în Render → Environment, apoi **Manual Deploy**.
- **Eroare 500 pe pagină:** `APP_KEY` lipsește sau nu are prefixul `base64:`.
- **Primul request durează până la un minut:** e normal pe planul Free, serviciul adoarme după 15 minute de inactivitate (`docs/arhitectura.md` §2).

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
