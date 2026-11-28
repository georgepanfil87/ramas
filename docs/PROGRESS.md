# Jurnal de progres

> Ținut la zi de Claude Code după fiecare pas (`CLAUDE.md` §1.3).

## Stare curentă

- **Modul:** M1
- **Pas:** 3 încheiat (următorul: pasul 4 — Autentificare backend)
- **Ultimul commit:** vezi `git log` pe `m1/pas-3-deploy-confirmation`

## Pași încheiați

| Data | Modul / Pas | Rezumat | Commit |
|---|---|---|---|
| 2026-11-28 | M1 · Pasul 1 | Scaffold Laravel 13 + React/TS, token-uri, comenzi standard, rutare SPA | `feat(m1): project scaffold` |
| 2026-11-28 | M1 · Pasul 2 | Dockerfile multi-stage, entrypoint cu migrații, compose (app, Postgres, Mailpit), TrustProxies | `feat(m1): docker image and local environment` |
| 2026-11-28 | M1 · Pasul 3 | render.yaml (Docker, Frankfurt, /up), instrucțiuni Neon + Render în README; deploy confirmat pe Render + Neon | `feat(m1): render blueprint and deploy guide` |

## Decizii luate în timpul implementării

> Orice decizie care nu era în documentație, aprobată de utilizator.

- **2026-11-28 · M1/1:** librării de unelte aprobate în plus față de arhitectura.md §3: `typescript`, `@types/react`, `@types/react-dom`, `@vitejs/plugin-react`, `@eslint/js`, `typescript-eslint`, `eslint-plugin-react-hooks`, `jsdom`, `pestphp/pest-plugin-laravel`; dependențele shadcn `class-variance-authority`, `clsx`, `tailwind-merge`, `tw-animate-css`.
- **2026-11-28 · M1/1:** scoase din scheletul Laravel: `laravel/tinker`, `laravel/pail`, `laravel/pao`, `concurrently`, `@laravel/multiplex`.
- **2026-11-28 · M1/1:** fontul Inter e self-hosted (`public/fonts/inter/InterVariable.woff2`, SIL OFL 1.1), fără CDN.
- **2026-11-28 · M1/1:** token-uri dark nedefinite în mockup, aprobate: `muted` `#2A2723`, `muted-foreground` `#A39D92`, `input` `#3A3631`, `primary-foreground` `#141311`, `planned` `#A39D92` cu contur `#4A453E`. Toate perechile text/fundal ≥ 4,5:1.
- **2026-11-28 · M1/1:** testele Pest folosesc Postgres (`phpunit.xml`, baza `ramas_test`); baza locală vine din `docker compose` în pasul 2.
- **2026-11-28 · M1/1:** Larastan nivel 8; textele paginii provizorii („Cât îți rămâne până la următorul salariu.”) aprobate.
- **2026-11-28 · M1/1:** discul `public` și `storage:link` scoase din `config/filesystems.php`, iar `serve` dezactivat pe discul `local` (aplicația nu stochează fișiere, arhitectura.md §2).
- **2026-11-28 · M1/1:** `INSTALARE.md` rămâne local, ignorat în git.
- **2026-11-28 · M1/2:** serviciul `app` din `docker-compose.yml` e imaginea de producție (varianta A); lucrul zilnic rămâne pe host (`php artisan serve` + `npm run dev`) cu Postgres și Mailpit din compose.
- **2026-11-28 · M1/2:** imagini: `node:24-alpine` (doar build), `serversideup/php:8.6-fpm-nginx` (producție), `postgres:17-alpine` și `axllent/mailpit:v1.34.0` (doar local).
- **2026-11-28 · M1/2:** TrustProxies are încredere în toate proxy-urile (arhitectura.md §2), dar doar pentru antetele `For`/`Proto`/`Port`, nu și `X-Forwarded-Host`; în producție URL-urile generate sunt fixate pe `APP_URL` (`URL::forceRootUrl`), ca linkurile din emailuri să nu poată fi deturnate.
- **2026-11-28 · M1/3:** `APP_URL` nu e în `render.yaml`: dacă lipsește, aplicația folosește `RENDER_EXTERNAL_URL` (injectat de Render); se setează manual doar pentru un domeniu propriu. **De confirmat de utilizator** (arhitectura.md §5 îl listează).
- **2026-11-28 · M1/3:** `APP_KEY` cu `sync: false` (valoarea `generateValue` din Render nu e o cheie Laravel validă); se generează local cu `php artisan key:generate --show`.
- **2026-11-28 · M1/3:** `DB_SSLMODE=require` ca nivel minim de TLS, pe lângă `sslmode=require` din `DB_URL`; timeout de conectare 10 s; `migrate` reîncearcă de 10 ori la pornire (Neon cold start).
- **2026-11-28 · confirmări utilizator:** `APP_URL` rămâne în afara `render.yaml` (fallback pe `RENDER_EXTERNAL_URL`); conexiunea la Neon rămâne `sslmode=require`; versiunea minimă PHP e **8.4** (`composer.json` `php: ^8.4`, README); imaginile Docker `node:24-alpine`, `serversideup/php:8.6-fpm-nginx`, `postgres:17-alpine`, `axllent/mailpit` și pachetele rămase din scheletul Laravel (`fakerphp/faker`, `mockery/mockery`, `nunomaduro/collision`, `vite`, `@tailwindcss/vite`, `laravel-vite-plugin`) sunt aprobate.

## M1 · Pasul 1 — Scaffold · 2026-11-28
- Branch: `m1/pas-1-scaffold` · commit `feat(m1): project scaffold`
- Făcut: proiect Laravel 13.44 cu React 19 + TS în `resources/js` (laravel-vite-plugin); Tailwind v4 cu token-urile din `tokens.md` (light + dark) și shadcn/ui inițializat (`components.json`, `cn`); Inter self-hosted; ESLint, Prettier, Pint, Larastan, Pest, Vitest; comenzile standard din `CLAUDE.md` §7; catch-all Blade pentru SPA (exclude `/api`, `/sanctum`, `/up`) și 404 JSON uniform pe `/api/*` (`{ message, errors }`, mesaj în română); structura de foldere din arhitectura.md §4; `.env.example`, `README.md`, `.gitignore` întărit.
- Teste: 11 Pest, 3 Vitest, toate trec
- Criterii de acceptare: toate ✅
- Note din revizie (neblocante):
  - defaults din config încă de schelet: `QUEUE_CONNECTION` → `database`, `LOG_CHANNEL` → `stack`, `DB_CONNECTION` → `sqlite`, `MAIL_MAILER` → `log`. De pus pe `sync` / `stderr` / `pgsql` / `smtp` în pasul 2 (Docker, loguri pe stderr), înainte de emailurile din pasul 4 (driverul `log` ar scrie link-urile de verificare în loguri);
  - token-urile `income-subtle`, `warning-subtle*`, `primary-hover`, `badge-*`, `outline-border` nu au valori dark nici în `tokens.md`; de propus înainte de primul component care le folosește (M1/5);
  - `DatabaseSeeder` din schelet creează `test@example.com` / `password`; de protejat (doar local) când se lucrează pe `users` în pasul 4;
  - TrustProxies și `Cache-Control: no-store` pe API: în pașii 2 și 4;
  - pachetele implicite ale scheletului rămase (`fakerphp/faker`, `mockery/mockery`, `nunomaduro/collision`, `vite`, `@tailwindcss/vite`, `laravel-vite-plugin`) nu sunt numite explicit în arhitectura.md §3 — de confirmat;
  - excluderea `/sanctum` din SPA va fi testată real abia când există `/sanctum/csrf-cookie` (pasul 4).
- Întrebări deschise / propuneri de modificare a docs:
  - `docs/arhitectura.md` §3: propun adăugarea listei de unelte aprobate mai sus și a pachetelor implicite ale scheletului;
  - `docs/design/tokens.md`: propun trecerea valorilor dark aprobate și completarea celor lipsă (vezi notele).

## M1 · Pasul 2 — Docker și mediul local · 2026-11-28
- Branch: `m1/pas-2-docker-local-env` · commit `feat(m1): docker image and local environment`
- Făcut: `Dockerfile` multi-stage (Node pentru build-ul Vite → `serversideup/php` FPM + Nginx, `composer install --no-dev --optimize-autoloader`, rulează ca `www-data`); `docker/entrypoint.sh` (`$PORT` → Nginx) și `docker/entrypoint.d/60-ramas-laravel.sh` (`config:cache`, `route:cache`, `view:cache`, `migrate --force` cu 5 reîncercări); `docker-compose.yml` (app = imaginea de producție, Postgres 17 cu baza `ramas_test` creată de `docker/postgres/create-test-db.sh`, Mailpit; porturi doar pe 127.0.0.1); `.dockerignore`; TrustProxies; defaults din config pe `stderr` / `sync` / `pgsql` / `smtp`; `MAIL_MAILER=smtp` în `.env.example`; seeder-ul cu cont de test doar în `local`; README cu Docker și lucrul zilnic.
- Teste: 15 Pest, 3 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - `docker compose up` (volum nou): migrațiile rulează automat la pornire (3 × DONE în logurile `app`); la repornire „Nothing to migrate”;
  - `/up` → 200 prin compose (port 8000) și cu `PORT=10000`;
  - imaginea de producție: fără `node_modules` și fără Node; Composer raportează `dev: false`, 0 pachete de dev; fără `tests/`, `docs/`, `.env` și configurările uneltelor de dev.
- Note din revizie: blocante rezolvate — `docker/postgres/init.sql` era ignorat de regula `*.sql` (înlocuit cu un script `.sh`); `X-Forwarded-Host` nu mai e de încredere și URL-urile sunt fixate pe `APP_URL` în producție (teste în `tests/Feature/TrustProxiesTest.php`). Neblocante:
  - Neon (pasul 3): `DB_SSLMODE=require`, timeout de conectare și o fereastră mai lungă de reîncercare la `migrate` pentru cold start;
  - `render.yaml` (pasul 3): `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL` cel puțin `info`, `SESSION_SECURE_COOKIE=true`;
  - throttling-ul pe IP (pasul 4) depinde de `X-Forwarded-For` de la Render; cheia de limitare să combine IP + email, cu test;
  - `app` din compose rulează cu `APP_ENV`/`APP_DEBUG` din `.env` (local, debug activ);
  - `intl` nu e în imaginea `serversideup`; de adăugat dacă o cere formatarea banilor sau a datelor.
- Întrebări deschise / propuneri de modificare a docs:
  - `composer.json` cere `php ^8.3`, dar `composer.lock` conține pachete de dev care cer PHP ≥ 8.4; propun „PHP 8.4+” în README și `docs/arhitectura.md` §1, sau fixarea `config.platform.php`;
  - `docs/arhitectura.md` §3: propun adăugarea imaginilor de dev (`postgres:17-alpine`, `axllent/mailpit`) și a imaginii de build `node:24-alpine`.

## M1 · Pasul 3 — Deploy timpuriu · 2026-11-28
- Branch: `m1/pas-3-render-deploy` · commit `feat(m1): render blueprint and deploy guide`
- Făcut: `render.yaml` (Web Service Docker, Frankfurt, plan Free, `healthCheckPath: /up`, autoDeploy din `main`; variabilele de producție din arhitectura.md §5, secretele cu `sync: false`); `APP_URL` cu fallback pe `RENDER_EXTERNAL_URL`; timeout de conectare pgsql 10 s și `DB_SSLMODE=require`; 10 reîncercări la `migrate`; README „Deploy pe Render + Neon” (Neon Frankfurt pooled cu `sslmode=require`, `APP_KEY`, Blueprint, verificare, depanare); `BNR_TIMEOUT_SECONDS` în `.env.example`.
- Teste: 18 Pest, 3 Vitest, toate trec
- Criterii de acceptare: toate ✅ (confirmate de utilizator pe 2026-11-28, după deploy-ul real):
  - [x] utilizatorul face deploy urmând doar `README.md`;
  - [x] URL-ul `https://...onrender.com` servește pagina React;
  - [x] migrațiile au rulat pe Neon.
  - Dovadă locală (simulare de producție): imaginea cu `APP_ENV=production`, fără `APP_URL`, cu `RENDER_EXTERNAL_URL` și `DB_URL` în format Neon → migrațiile rulează, `/up` 200, asset-urile pe `https://…onrender.com`, cookie-uri `secure`, 404 JSON în română.
- Note din revizie (neblocante):
  - pentru Neon se poate folosi `sslmode=verify-full&sslrootcert=system` (verifică și certificatul); arhitectura.md §5 cere `require`;
  - un `migrate` eșuat afișează în loguri host-ul, baza și eventual utilizatorul DB (nu parola); acceptabil pentru depanare;
  - pasul 4: SMTP cu TLS obligatoriu (`MAIL_SCHEME`), `SESSION_ENCRYPT=true` în producție, `SESSION_DOMAIN` rămâne gol pe `*.onrender.com`;
  - la runtime, cu Neon adormit, utilizatorul primește un 500 generic după 10 s; mesajul clar cerut de arhitectura.md §2 vine odată cu stările globale (X*);
  - migrațiile rulează prin conexiunea pooled (cum cere §5); dacă PgBouncer dă erori la `migrate`, se trece pe conexiunea directă doar pentru migrații.
- Întrebări deschise / propuneri de modificare a docs:
  - confirmă omiterea `APP_URL` din `render.yaml` (fallback pe `RENDER_EXTERNAL_URL`); propun o notă în arhitectura.md §5;
  - vrei `sslmode=verify-full` în loc de `require`? (ar schimba arhitectura.md §5).

## Întrebări deschise

- Niciuna. Propuneri de modificare a docs (le aplică utilizatorul):
  - `docs/arhitectura.md` §1: „PHP 8.4+” în loc de „PHP 8.3+”;
  - `docs/arhitectura.md` §3: uneltele de build aprobate la M1/1, pachetele implicite ale scheletului și imaginile Docker de mai sus;
  - `docs/arhitectura.md` §5: notă că `APP_URL` poate lipsi pe Render (fallback pe `RENDER_EXTERNAL_URL`);
  - `docs/design/tokens.md`: valorile dark aprobate la M1/1 și cele încă nedefinite (`income-subtle`, `warning-subtle*`, `primary-hover`, `badge-*`, `outline-border`).
