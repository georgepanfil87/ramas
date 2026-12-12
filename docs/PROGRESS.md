# Jurnal de progres

> Ținut la zi de Claude Code după fiecare pas (`CLAUDE.md` §1.3).

## Stare curentă

- **Modul:** M2 — Bani, monede, conturi, categorii, tranzacții
- **Pas:** 6 încheiat — toți pașii M2 sunt gata (următorul: Demo M2, apoi M3)
- **Ultimul commit:** vezi `git log` pe `m2/pas-6-account-balances`

## Pași încheiați

| Data | Modul / Pas | Rezumat | Commit |
|---|---|---|---|
| 2026-11-28 | M1 · Pasul 1 | Scaffold Laravel 13 + React/TS, token-uri, comenzi standard, rutare SPA | `feat(m1): project scaffold` |
| 2026-11-28 | M1 · Pasul 2 | Dockerfile multi-stage, entrypoint cu migrații, compose (app, Postgres, Mailpit), TrustProxies | `feat(m1): docker image and local environment` |
| 2026-11-28 | M1 · Pasul 3 | render.yaml (Docker, Frankfurt, /up), instrucțiuni Neon + Render în README; deploy confirmat pe Render + Neon | `feat(m1): render blueprint and deploy guide` |
| 2026-11-28 | M1 · Pasul 4 | Sanctum SPA: register, login, logout, me, verificare email, resetare parolă, throttling, emailuri în română | `feat(m1): authentication backend` |
| 2026-11-28 | M1 · Pasul 5 | Router, TanStack Query, client API (CSRF/401/419), ecranele A1–A4, layout mobil + desktop, S1, „În curând” | `feat(m1): frontend shell and auth screens` |
| 2026-11-29 | M1 · Pasul 6 | BelongsToUser (fail-closed), policy de bază, assertIsolated(), PATCH /settings + S2, CI GitHub Actions | `feat(m1): tenancy base, settings and CI` |
| 2026-11-29 | M2 · Pasul 1 | Stratul de bani: `Amount` peste brick/money, `MoneyCast`, formatare ro-RO identică PHP/TS, parsare în `money.ts` | `feat(m2): money layer` |
| 2026-11-29 | M2 · Pasul 2 | `fx_rates`, client BNR (HTTP + fake), parser XML cu `multiplier`, `FxService::rateFor` (selecție, fișier 10 zile/anual, pending, manual, estimat) | `feat(m2): BNR FX service` |
| 2026-12-11 | M2 · Pasul 3 | API conturi + categorii (arhivare în loc de ștergere), categorii implicite la înregistrare, ecranele S3 și S4 | `feat(m2): accounts and categories` |
| 2026-12-12 | M2 · Pasul 4 | API tranzacții (venit, cheltuială, transfer între monede), conversie FX la salvare, curs manual, reîncercare pending, filtre, paginare | `feat(m2): transactions API` |
| 2026-12-12 | M2 · Pasul 5 | Ecranele T1 (listă, filtre, desktop), T2 (bottom sheet), T3 (detaliu, ștergere), T4 (transfer între monede); `GET /fx/rate`; totaluri în `meta` | `feat(m2): transactions UI` |
| 2026-12-12 | M2 · Pasul 6 | Soldurile conturilor într-o singură interogare (deschidere + confirmate după `opening_date`), echivalentul în lei la ultimul curs BNR, totalul în S3 | `feat(m2): account balances` |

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
- **2026-11-28 · M1/4 (utilizator):** `users` are cheie primară ULID de acum (migrație nouă care reface tabelele de auth din schelet, goale în producție; refuză să ruleze dacă există utilizatori); fără login automat după înregistrare (linkul de verificare merge fără sesiune; retrimiterea e publică, pe email, cu răspuns neutru); linkuri `/login?verified=ok|expired|invalid` și `/reset-password/{token}?email=…`, valabile 60 min; fără câmp de confirmare a parolei.
- **2026-11-28 · M1/4 (confirmat de utilizator):** `GET /auth/me` e rută protejată (neverificat → 403; starea vine din răspunsul la login, `email_verified`); `SANCTUM_STATEFUL_DOMAINS` gol → valorile implicite + host-ul din `APP_URL`; linkul de verificare limitat la 6/min; cererea de link și resetarea au limite separate de 3/min; tokenurile API Sanctum sunt dezactivate (doar sesiune SPA); parolele peste 72 de bytes sunt respinse (limita bcrypt); `render.yaml`: `MAIL_SCHEME=smtps` pe 465, `SESSION_ENCRYPT=true`; compose fixează `APP_NAME`, `APP_LOCALE`, `MAIL_FROM_NAME`.
- **2026-11-28 · M1/5 (utilizator):** A4 fără câmp „Confirmă parola” (abatere de la mockup); bifa Termeni + Politica de confidențialitate obligatorie pe A2, validată și pe server (`terms` accepted, nu se salvează), linkurile duc la „În curând” până la paginile legale; indicatorul de parolă arată doar lungimea (fără „Bună/Slabă”); S1 cu toate intrările din mockup, toate spre „În curând”.
- **2026-11-28 · M1/5 (implementare):** căile SPA în engleză (`/login`, `/register`, `/verify-email`, `/forgot-password`, `/reset-password/:token`, `/more`, `/legal/terms`, `/legal/privacy`); „Am greșit adresa” → `/register`; pe desktop blocul utilizatorului deschide S1; tema urmează sistemul (înlocuit: vezi decizia „temă luminoasă implicită”); ecranele de auth pe desktop sunt o coloană centrată (mockup-ul are doar varianta de telefon); exporturile din mockup sunt pe planșe, nu per ID.
- **2026-11-28 · M1/5 (utilizator):** valori dark pentru token-urile secundare: `primary-hover` `#A9C6E5`, `income-subtle` `#1B3226`, `warning-subtle` `#3A2B12` / text `#F0B357`, `badge-neutral` `#2E2B26` / text `#D9D4CA`, `badge-auto` `#1E2C3B` / text `#8FB4DB`, `outline-border` `#3F5468` (decorativ); A3 păstrează emailul în `sessionStorage` și are „Ieși din cont”.
- **2026-11-28 · M1/5 (utilizator):** tema luminoasă e implicită și nu mai urmează setarea sistemului; valorile dark rămân în `app.css` pentru comutatorul de temă din S2 (Luminoasă / Întunecată / Ca sistemul).
- **2026-11-29 · M1/6 (implementare):** S2 salvează la fiecare modificare (mockup-ul nu are buton „Salvează”), cu actualizare optimistă și revenire la eroare; selectoare native afișate ca rânduri; textul de sub „Include ce a rămas…” fără suma „(acum 420,00 lei)”, care vine cu rezumatul de ciclu (M4); eticheta pentru `calendar`: „Luna calendaristică” (din O1); `BelongsToUser` e fail-closed (fără utilizator autentificat nu vede nimic; contextele de sistem folosesc `forUser()`), refuză `user_id` străin la creare și schimbarea lui `user_id`; fallback-ul API răspunde 404 uniform pentru orice metodă HTTP (înainte: 405 pentru non-GET); acțiunile GitHub fixate pe SHA, cu Dependabot.
- **2026-11-29 · M2/1 (utilizator):** la parsare, un punct urmat de exact 3 cifre (fără virgulă) e separator de mii (`1.234` = 1.234,00; `12.345` = 12.345,00), iar spațiul e acceptat ca separator de mii; valutele se afișează cu simbolul scurt Intl ro-RO (`narrowSymbol`: `€`, `$`, `£`, `Ft`…; codul ISO unde nu există simbol, ex. `CHF`); sunt acceptate doar monedele ISO cu 2 zecimale (JPY, KRW, KWD etc. sunt refuzate).
- **2026-11-29 · M2/2 (utilizator):** cursul pentru o dată D e final doar când `fx_rates` are, pentru acea valută, un curs datat D sau mai târziu și unul în cele 10 zile până la D; altfel se descarcă fișierul (10 zile dacă D e în ultimele 10 zile, altfel anul lui D, iar la nevoie anul anterior), fiecare fișier cel mult o dată la 30 de minute; monedele acceptate sunt RON + valutele BNR cu 2 zecimale, fără BGN (euro din 2026) — 33 în total; `fx_estimated` se decide după „azi” în `users.timezone`, iar fișierele și cooldown-ul după calendarul BNR (Europe/Bucharest).
- **2026-11-29 · M2/2 (implementare):** XML invalid = BNR indisponibil; dacă BNR nu poate fi întrebat (acum sau la ultima încercare din cele 30 de minute), rezultatul e `pending` cu cel mai recent curs ≤ D, altfel cu ultimul cunoscut, altfel fără curs; nu se cer fișiere anuale înainte de 2005.
- **2026-12-11 · M2/3 (utilizator):** categoriile implicite au exact numele din domeniu.md §3 (mockup-ul S4 e ilustrativ); „Sold actual” la creare = `opening_balance_minor`, cu `opening_date` = azi în `users.timezone`, doar afișat la editare (echivalentul în lei și totalul vin în pasul 6); soldul de deschidere poate fi 0 sau pozitiv, nu negativ; regula „moneda nu se mai schimbă după tranzacții” verifică tabelul `transactions` dacă există (testată cu un tabel de test până la pasul 4); iconițele și culorile categoriilor implicite sunt propuse de Claude Code (paleta mockup-ului S4).
- **2026-12-11 · M2/3 (implementare):** tipul unei categorii nu se schimbă după creare; DELETE doar pentru resursele nefolosite (409 altfel); la schimbarea monedei unui cont fără tranzacții, cifrele soldului rămân aceleași în noua monedă; categoriile implicite apar în ordine alfabetică.
- **2026-12-12 · M2/4 (utilizator):** `counter_amount_minor` e opțional: la aceeași monedă e egal cu suma trimisă, altfel e valoarea trimisă sau conversia BNR din data transferului (prin RON, HALF_UP o singură dată); status-ul unei tranzacții manuale vine din dată (după azi în `users.timezone` → `planned`, altfel `confirmed`); căutarea `q` acoperă descrierea, comerciantul și nota (fără diferență de majuscule) plus suma exactă, dacă textul e o sumă (ca în mockup-ul T1); conversiile `pending` se reîncearcă la citire (listă și detaliu), iar cursul manual (`fx_rate`) intră în acest pas.
- **2026-12-12 · M2/4 (implementare):** tipul unei tranzacții nu se schimbă la editare; categoria e obligatorie în API la venit/cheltuială (coloana rămâne nullable pentru importuri); data între 2005-01-01 și 2099-12-31; o tranzacție nouă nu poate folosi un cont sau o categorie arhivată, dar la editare poate păstra contul sau categoria existentă; `fx_rate: null` la editare revine la BNR; suma primită trimisă de utilizator se păstrează cât timp suma, data și conturile nu se schimbă; cu un curs `pending`, suma primită nu se calculează (422, utilizatorul o introduce); cursul manual are cel mult 5 cifre întregi și 8 zecimale; erorile SQL se loghează doar cu SQLSTATE (binding-urile sunt mascate), iar textele libere trebuie să fie UTF-8 valid, fără caractere de control.
- **2026-12-12 · M2/5 (utilizator):** componentele shadcn dialog, sheet și tabs aprobate; în T2, moneda de lângă sumă e eticheta contului ales (nu un selector); `GET /transactions` are `meta.summary` (confirmate, planificate, cheltuit = cheltuielile confirmate în lei, pe tot setul filtrat) și `meta.day_totals` (pentru zilele din pagină: venituri confirmate minus cheltuieli confirmate în lei, pe ziua întreagă, fără transferuri); `GET /api/v1/fx/rate` pentru precompletarea sumei primite în T4.
- **2026-12-12 · M2/5 (implementare):** contul implicit = ultimul folosit, ținut în `localStorage` (doar ID-ul contului, per utilizator); grid-ul T2 arată primele 7 categorii în ordinea din S4, plus „Toate”; filtrul „Perioadă”: toată perioada (implicit), luna aceasta, luna trecută, interval ales; filtrele și căutarea stau în URL; tabelul desktop e sortat doar după dată; T3 arată data cursului folosit (ex. 5 ian pentru o tranzacție de Bobotează), nu data tranzacției ca în mockup; „Scanează bon” lipsește (M5); suma primită se trimite doar dacă e scrisă de utilizator (altfel o calculează serverul cu aceleași cursuri); ＋ și „+ Adaugă” deschid sheet-ul, iar `/add` redirecționează spre listă cu sheet-ul deschis; pachetul `cn` adăugat automat de shadcn a fost scos.
- **2026-12-12 · M2/6 (utilizator):** soldul unui cont = sold de deschidere + tranzacțiile confirmate cu `occurred_on` strict după `opening_date` (cele din ziua creării sau de dinainte sunt deja incluse în „Sold actual”).
- **2026-12-12 · M2/6 (implementare):** echivalentul în lei folosește cursul BNR de azi (în `users.timezone`), cerut o dată pe monedă; totalul din S3 cuprinde conturile active, inclusiv economiile (ca în mockup), fără cele arhivate; `meta.total.complete = false` când un sold în valută nu are încă niciun curs; soldul negativ apare cu formatul serverului („-360,00 lei”), fără roșu.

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

## M1 · Pasul 4 — Autentificare (backend) · 2026-11-28
- Branch: `m1/pas-4-auth-backend` · commit `feat(m1): authentication backend`
- Făcut: `laravel/sanctum` (SPA cookie, `statefulApi`); migrație ULID pentru `users`/`sessions`/`password_reset_tokens` cu câmpurile și constrângerile din domeniu.md §3; endpoint-uri `/api/v1/auth`: `register`, `login`, `logout`, `me`, `email/verify/{id}/{hash}` (semnat, fără sesiune), `email/resend`, `password/forgot`, `password/reset`; Form Requests, `UserResource`, controllere subțiri; parolă min. 10 + `uncompromised()` + max. 72 bytes; limite login 5/min (email+IP), register 3/min (IP), forgot și reset 3/min (email+IP), resend 1/min (email); emailuri de verificare și resetare în română (`lang/ro/mail.php`, `lang/ro.json`); erori API uniforme în română (401/403/404/405/419/422/429/500); `Cache-Control: no-store` pe `/api/v1`; erorile SMTP se loghează fără adrese; HIBP înlocuit cu un fake în teste, rețeaua blocată în teste.
- Teste: 64 Pest, 3 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - teste feature pentru fiecare flux: `RegisterTest`, `SessionTest` (inclusiv login greșit), `MeTest`, `EmailVerificationTest` (inclusiv link expirat), `PasswordResetTest`, `ThrottlingTest`, `HardeningTest`;
  - neverificat → 403 pe rutele protejate: `MeTest` „answers 403 to an unverified user on protected routes”;
  - emailurile ajung în Mailpit: verificat manual prin `docker compose` (ambele emailuri, în română, de la „Rămas”; linkul real de verificare → `/login?verified=ok`).
- Note din revizie: blocante rezolvate — `SANCTUM_STATEFUL_DOMAINS` lipsea din `.env.example`; un antet `Authorization: Bearer` producea 500 (tokenurile Sanctum dezactivate, test). Rezolvate și: login fără sesiune răspunde 419 înainte de verificarea parolei; parole > 72 bytes; 500 uniform pe `/api`; loguri SMTP fără adrese; limite separate pentru forgot/reset. Neblocante:
  - înregistrarea dezvăluie dacă un email are deja cont (422, prin design; limitat la 3/min/IP); forgot și resend sunt neutre, dar un cont existent răspunde mai lent (email sincron);
  - limitele sunt exact cele din modul; propunere: limite secundare doar pe IP (login ~30/min, resend ~10/min) contra password spraying;
  - de verificat în producție: linkul de verificare și `request()->ip()` în spatele proxy-ului Render (smoke test după deploy);
  - fallback-ul Sanctum include `localhost` și în producție (risc neglijabil);
  - unicitatea emailului e case-sensitive în DB; normalizarea e în Form Requests;
  - verificarea HIBP (`uncompromised`) e un apel extern sincron (k-anonymity, timeout 30 s), cerut de modul.
- Întrebări deschise / propuneri de modificare a docs:
  - răspuns utilizator (2026-11-28): deciziile de la M1/4 sunt confirmate; înregistrarea rămâne cu mesajul „Există deja un cont cu acest email”; fără limite secundare pe IP;
  - `docs/arhitectura.md`: de adăugat Have I Been Pwned ca serviciu extern folosit la înregistrare și resetare (aprobat de utilizator).

## M1 · Pasul 5 — Shell-ul frontend și ecranele de auth · 2026-11-28
- Branch: `m1/pas-5-frontend-shell` · commit `feat(m1): frontend shell and auth screens` (plus `docs(design): add mockup exports`)
- Făcut: `react-router` + TanStack Query; clientul API `resources/js/lib/api.ts` (`/sanctum/csrf-cookie` înainte de prima cerere care modifică date; 419 → reîmprospătare CSRF și o singură reîncercare; 401 → golește cache-ul și duce la `/login`); gărzi pentru rute (vizitator / neverificat / verificat); ecranele A1–A4; layout protejat cu bara de jos (mobil, 68 px, 5 destinații) și sidebar 248 px (desktop, ca D1); S1; pagina „În curând”; componentele shadcn button/input/label/checkbox ajustate la token-uri; `strings/ro.ts`; tema după sistem; `Referrer-Policy: no-referrer` pe pagina SPA; backend: `terms` obligatoriu la înregistrare.
- Teste: 65 Pest, 29 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - fluxul complet cont nou → email → verificare → login → layout protejat → logout: rulat prin UI în Chrome headless (CDP) pe aplicația din compose, cu linkurile reale din Mailpit; plus resetarea parolei și login cu parola nouă;
  - erorile de validare de la server apar sub câmpuri, în română: `forms.test.tsx` și în browser („Există deja un cont cu acest email.” sub Email);
  - ecranele ca în mockup la 390 și 1440 px: capturi comparate cu planșele A, S, D1 (mod luminos și întunecat).
- Note din revizie (neblocante):
  - un utilizator logat dar neverificat care reîncarcă A3 pierde emailul (`/auth/me` răspunde 403 fără date): butonul „Retrimite” dispare, iar A3 nu are ieșire din cont (nici mockup-ul);
  - emailul circulă în query string (`?email=`) spre A3 și A1 (rămâne în istoricul browserului);
  - mărimile tipografice sunt valori arbitrare Tailwind care respectă tokens.md, dar nu sunt mapate ca token-uri `--text-*`;
  - lipsesc teste pentru gărzi, pentru handlerul global de 401 și pentru logout (A1, A2, A4 și clientul API sunt acoperite);
  - bundle-ul JS e un singur fișier de peste 500 kB (fără code splitting);
  - token-urile dark lipsă (`income-subtle`, `warning-subtle*`, `badge-*`) afectează mesajele în modul întunecat;
  - CLI-ul shadcn a instalat greșit pachetul npm `cn` (alias nerezolvat); a fost eliminat, componentele folosesc `@/lib/utils`.
- Întrebări deschise / propuneri de modificare a docs:
  - A3 pentru utilizatorul neverificat după reîncărcare — răspuns utilizator: ambele. Rezolvat pe `m1/pas-5-verify-email-session`: emailul se păstrează în `sessionStorage` (tab-ul curent; se șterge la verificare și la logout), iar A3 are „Ieși din cont” pentru utilizatorul logat și neverificat (abatere de la mockup, aprobată); 3 teste noi (`verifyEmail.test.tsx`);
  - `docs/design/mockup.md` și `docs/design/tokens.md` — utilizatorul a cerut modificarea: Claude Code nu scrie în `docs/` (CLAUDE.md §1.6, hook), deci a pregătit un patch (index pe planșe, valorile dark aprobate, valorile dark propuse, token-uri `text-*`) pe care îl aplică utilizatorul; valorile dark propuse au fost aprobate de utilizator și sunt în `resources/css/app.css`; patch-ul conține și modificările pentru `docs/arhitectura.md` (PHP 8.4+, librăriile, uneltele și imaginile aprobate, Have I Been Pwned, nota despre `APP_URL`);
  - planșa Im (importul de extrase bancare) din `docs/design/screens/` e încă necomisă: hook-ul de siguranță o blochează, o comite utilizatorul.

## M1 · Pasul 5 — remediere: email care nu poate fi trimis · 2026-11-28
- Branch: `m1/pas-5-mail-failure` · commit `fix(m1): registration succeeds when mail cannot be sent`
- Problema: pe Render fără date SMTP, înregistrarea crea contul, dar răspundea 500; la reîncercare apărea „Există deja un cont cu acest email”.
- Făcut: `App\Support\MailDelivery::attempt()` prinde erorile de transport SMTP la înregistrare, retrimiterea verificării și cererea de resetare a parolei; eroarea se raportează (în log doar `mail.transport_failed` și codul, fără adrese), iar răspunsul rămâne cel normal (201 / 202 neutru); utilizatorul ajunge pe A3 și poate cere retrimiterea după ce SMTP-ul e configurat. README: nota despre SMTP lipsă.
- Teste: 68 Pest (3 noi în `MailFailureTest`, care pică fără remediere), 32 Vitest, toate trec.
- De făcut de utilizator: cont la un furnizor SMTP din UE (propunere: Brevo), de preferat cu domeniu propriu, apoi `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` în Render.

## M1 · Pasul 6 — Baza multi-tenant, setările și CI · 2026-11-29
- Branch: `m1/pas-6-tenancy-settings-ci` · commit `feat(m1): tenancy base, settings and CI`
- Făcut: trait `App\Models\Concerns\BelongsToUser` (scope global fail-closed pe utilizatorul autentificat, `user_id` automat și protejat, `forUser()` pentru contexte de sistem); `App\Policies\OwnedByUserPolicy` (resursa altui utilizator → 404); helper `assertIsolated()` în `tests/TestCase.php`, exersat pe modelul de test `tests/Fixtures/Note` (analizat și de Larastan); `PATCH /api/v1/settings` (`salary_day` 1–31, `cycle_mode`, `include_carryover`, `timezone` din lista IANA; actualizare parțială; câmpurile străine ignorate); ecranul S2 (doar secțiunea „Ciclu”) cu componenta shadcn `switch`; fallback-ul API pentru toate metodele; `.github/workflows/ci.yml` (backend: PHP 8.6 + Postgres 17 → Pint, Larastan, Pest; frontend: Node 24 → tsc, ESLint, Vitest, build) și `.github/dependabot.yml`.
- Teste: 109 Pest, 37 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - ✅ validarea `salary_day` (1–31) și `timezone` (lista IANA): `SettingsTest` (0, 32, −5, „zece”, 10.5; `Europe/Atlantis`, `GMT+2`, `bucharest`, gol);
  - ✅ testul de izolare pe settings: `SettingsTest` › `isolation` (B nu schimbă setările lui A, nici prin `id`/`user_id` în payload; nu există URL pentru setările altcuiva); plus `BelongsToUserTest` cu `assertIsolated()` pe GET/PATCH/DELETE;
  - ✅ CI verde pe un PR de test: confirmat de utilizator pe GitHub (2026-11-29, PR #13), ambele job-uri (backend, frontend); înainte, pașii din workflow trecuseră și local pe o copie curată.
  - S2 verificat vizual de utilizator în browser.
- Note din revizie: blocant rezolvat — scope-ul global era permisiv fără utilizator autentificat (acum fail-closed, cu teste). Rezolvate și: `user_id` străin la creare și schimbarea lui `user_id` sunt refuzate; CI cu `persist-credentials: false` și acțiuni fixate pe SHA. Neblocante:
  - `Intl.supportedValuesOf('timeZone')` poate oferi alias-uri IANA vechi (ex. `Europe/Kiev`) pe care `timezone:all` le refuză (422, valoarea revine);
  - textul de sub „Include ce a rămas…” simplifică R din domeniu.md §8 (care include și soldurile de deschidere);
  - scope-ul folosește guard-ul implicit (`web`); acoperă doar Eloquent pe model, nu `DB::table()` sau tabele din `join`; modulele încarcă în continuare resursele prin relația utilizatorului;
  - `PATCH /settings` nu are throttle (necerut în M1);
  - două salvări foarte rapide pot afișa o clipă o valoare intermediară (rezultatul final e corect).
- Întrebări deschise / propuneri de modificare a docs:
  - fusurile orare — răspuns utilizator: filtrarea listei. S2 oferă doar fusurile acceptate de server (`resources/js/lib/timezones.ts`, generat din `DateTimeZone::ALL`; `TimezoneListTest` verifică că serverul le acceptă pe toate), nu lista din browser cu alias-uri vechi;
  - textul de sub „Include ce a rămas din ciclul anterior” — răspuns utilizator: schimbat în „Soldurile și ce a rămas din ciclurile anterioare se adaugă la „Disponibil acum”.”.

## M1 — încheiat · 2026-11-29
- Toți cei 6 pași sunt încheiați; CI-ul e verde pe GitHub, iar Render face deploy automat din `main`.
- Rămas pentru demo-ul M1 (cont nou de pe telefon pe URL-ul public, cu email de verificare): un furnizor SMTP din UE configurat în Render (`MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`). Fără el, conturile din producție se creează, dar nu pot fi verificate.
- Următorul: M2 — Tranzacții (`/pas M2 1`).

## M2 · Pasul 1 — Stratul de bani · 2026-11-29
- Branch: `m2/pas-1-money-layer` · commit `feat(m2): money layer`
- Făcut: `brick/money` 0.15.2; `app/Domain/Money`: `Amount` (subunități `int`, aritmetică brick/money, `convertedAt(rate)` = round_half_up(amount_minor × rate), doar monede ISO cu 2 zecimale), `MoneyFormatter` (ro-RO fără ext-intl, identic cu Intl `narrowSymbol`), `MoneyCast` (perechea `*_minor` + coloana de monedă), serializarea `{amount_minor, currency, formatted}`, excepții fără sume în mesaj (`AmountOutOfRange`, `UnsupportedCurrency`); `resources/js/lib/money.ts`: `parseToMinor`, `formatMinor`, `formatMoney` (fără aritmetică zecimală: string zecimal exact pentru Intl); `tests/Fixtures/money-format-cases.json`: 47 de cazuri comune PHP/TS, inclusiv toate cele 34 de valute BNR acceptate; `tsconfig.json`: ES2023 și `resolveJsonModule`.
- Teste: 186 Pest, 125 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - parsare: `money.test.ts` › `parseToMinor` (`1.234,56`, `1234.56`, `1234` acceptate; `12,345`, `-5`, `0`, text respinse; plus separatori amestecați, zecimale în exces, input prea lung);
  - formatare (RON, EUR, sume mari, zecimale): cazurile comune în `AmountTest` › `formatting` și `money.test.ts` › `formatMoney` (până la 12.345.678.901.234,56 și PHP_INT_MAX);
  - rotunjire HALF_UP: `AmountTest` › `rounding (HALF_UP)` (§9: 49,99 EUR × 4,9750 = 24870; 2,5 → 3; în jurul jumătății).
- Note din revizie: rezolvate — mesajele de eroare nu mai conțin sume (depășire de interval, `RangeError` în frontend), codul de monedă apare în mesaj doar dacă are formatul ISO, `MoneyCast` refuză valorile peste int64 în loc să le satureze, input-ul de sumă e limitat la 32 de caractere. Neblocante:
  - simbolul scurt nu e unic: AUD/CAD/USD/NZD/HKD/SGD/MXN sunt toate `$`, DKK/NOK/SEK toate `kr`;
  - sumele negative folosesc cratima ca Intl (`-49,99 €`), nu minusul tipografic din mockup (relevant pentru „Disponibil” negativ, M4);
  - paritatea PHP/TS e garantată pentru valutele din fixture (toate cele BNR); `Amount` acceptă și alte monede cu 2 zecimale (ex. ARS: Intl `$`, PHP `ARS`) — de restrâns la lista BNR în pasul 2;
  - `MoneyCast` scrie și coloana de monedă: nu se folosește pentru `amount_base_minor` (mereu RON, fără coloană de monedă) și trebuie decis cum se stochează moneda lui `counter_amount_minor` (§3 nu are o coloană pentru ea);
  - `Amount` acceptă și valori zero sau negative (pentru sume calculate); pozitivitatea sumelor stocate (§1) se validează în Form Requests;
  - harta de simboluri e copiată din ICU; dacă o versiune nouă de Node schimbă un simbol, testul comun pică și arată unde.
- Întrebări deschise / propuneri de modificare a docs:
  - `docs/domeniu.md` §1: de notat deciziile de parsare (punct + 3 cifre, spațiu) și afișarea cu simbolul scurt; §2/§3: de precizat lista de monede acceptate (BNR, cu 2 zecimale).

## M2 · Pasul 2 — Serviciul FX BNR · 2026-11-29
- Branch: `m2/pas-2-bnr-fx-service` · commit `feat(m2): BNR FX service`
- Făcut: tabelul global `fx_rates` (`currency`, `rate_date`, `rate` decimal(18,8) pentru 1 unitate, `source`; unic pe currency + rate_date; CHECK rate > 0) și modelul `FxRate`; `App\Domain\Fx`: `BnrClient` (interfață), `HttpBnrClient` (HTTPS, `BNR_TIMEOUT_SECONDS`, redirecturi doar HTTPS, max. 5 MB), `BnrXmlParser` (aplică `multiplier`, 8 zecimale HALF_UP, doar monedele acceptate, refuză DTD, ignoră zilele din viitor, verifică intervalul), `FxQuote` (coloanele `fx_*`, curs manual validat, `toBase()` = round_half_up(amount_minor × rate)), `FxService::rateFor(currency, D, userTimezone)`; `App\Domain\Money\SupportedCurrencies` (folosit și de `Amount`); `Tests\Fakes\FakeBnrClient`, legat în `TestCase`; fixture-uri XML sintetice în `tests/Fixtures/bnr/`.
- Teste: 236 Pest, 124 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - zi lucrătoare, weekend (ia vinerea), sărbătoare (6 ian. → 5 ian., 4,9750; §9: 49,99 EUR → 24870), HUF cu `multiplier` 100 (0,01274 pe unitate), dată veche (fișier anual; 1 ianuarie → anul anterior), BNR indisponibil (`pending`, cu sau fără ultimul curs): `FxServiceTest` și `BnrXmlParserTest`, pe fixture-urile din `tests/Fixtures/bnr/`;
  - niciun test nu atinge rețeaua: `FakeBnrClient` în `TestCase`, `Http::preventStrayRequests`, `HttpBnrClientTest` doar cu `Http::fake`.
- Note din revizie: blocante rezolvate — după descărcarea fișierului de 10 zile, o dată veche nu mai cerea fișierul anual (regula de „final” corectată, test de regresie); o dată din viitor cu BNR căzut pierdea `fx_estimated`; „azi” pentru `fx_estimated` e acum cel din `users.timezone`. Rezolvate și: fără fișiere anuale înainte de 2005 (fără cereri pentru ani arbitrari), redirecturi doar HTTPS, limită de 5 MB, refuz DTD (XXE, „billion laughs”), cursuri în afara `decimal(18,8)` refuzate, upsert într-o tranzacție, orice eroare la descărcare marchează fișierul ca eșuat; fixture-ul §9 pentru 2026-10-01 (EUR 4,9750). Neblocante:
  - hook-ul de bani semnalează `decimal('rate', 18, 8)`: fals pozitiv, §2 cere acest tip pentru curs;
  - garanția că un curs manual nu e suprascris la recitire se testează odată cu tranzacțiile (pasul 4);
  - dacă BNR răspunde, dar nu are niciun curs ≤ D pentru o valută, rezultatul e `pending` cu un curs de după D (interpretare a §2, care vorbește doar de „BNR nu răspunde”);
  - două cereri simultane în timpul unei descărcări pot primi o clipă rezultatul de dinainte (fără lock pe descărcare);
  - `BNR_TIMEOUT_SECONDS=5` are valoare în `.env.example` (nu e un secret).
- Întrebări deschise / propuneri de modificare a docs:
  - `docs/domeniu.md` §2: regula de „final” pentru cache, pauza de 30 de minute între descărcări, lista de monede (fără BGN) și faptul că `fx_estimated` folosește `users.timezone`.

## M2 · Pasul 3 — Conturi și categorii · 2026-12-11
- Branch: `m2/pas-3-accounts-categories` · commit `feat(m2): accounts and categories` (plus `fix(m1): keep the SPA session on GET requests`)
- Făcut: tabelele `accounts` (tip CHECK, sold ≥ 0) și `categories` (tip CHECK, nume unic pe tip fără diferență de majuscule), cu ULID și `user_id` cascade; modelele `Account` și `Category` (`BelongsToUser`, `MoneyCast` pe sold), politicile lor (404 pentru alt utilizator); endpoint-uri `/api/v1/accounts` și `/api/v1/categories`: listare (active; `?with_archived=1`; `?kind=` la categorii), creare, afișare, editare, ștergere doar dacă nu e folosită (409), arhivare, restaurare; `App\Support\ResourceUsage` (folosire verificată pe tabelele care referă contul sau categoria, pe măsură ce apar); categoriile implicite din §3 create la înregistrare, în aceeași tranzacție cu utilizatorul, plus o migrație de date pentru utilizatorii existenți; ecranele S3 (listă cu stări încărcare/gol/eroare, formular cont, arhivare, ștergere cu confirmare) și S4 (file Venituri/Cheltuieli, formular cu iconiță și culoare, „Arhivate” cu „Restaurează”); `parseToMinor(…, { allowZero })` pentru solduri; listele de monede, iconițe și culori sincronizate PHP/TS prin teste.
- Teste: 294 Pest, 143 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - moneda blocată după tranzacții, cu eroare clară: `AccountsTest` › „refuses to change the currency once the account has transactions” (cont sursă și destinație), plus `currency_locked` în UI;
  - arhivatele nu apar în selectoare, dar apar în istoric: `AccountsTest` și `CategoriesTest` › „lists only active … for selectors”, „lists archived … when asked”, „still shows an archived … by id”;
  - teste de izolare: `assertIsolated` pe show, update, delete, archive și restore pentru ambele resurse, plus listare, `user_id` injectat și nume duplicate între utilizatori.
  - S3 și S4 verificate în browser (Chrome headless, 390 și 1440 px), fără erori 401 după login.
- Note din revizie: blocant rezolvat — lipseau testele 401/403 pentru categorii. Rezolvate și: verificările de nume unic și încărcarea categoriei în Form Requests trec explicit prin utilizator; cererile simultane cu același nume de categorie dau 422 (nu 500); ID-urile din URL sunt codate în calea API; soldul și data lui nu mai sunt atribuibile în masă; mesajul pentru un cont folosit e generic („Contul e folosit…”). Neblocante:
  - `ResourceUsage` face câteva interogări pe fiecare element din liste (N+1, inclusiv `Schema::hasTable`); de optimizat în pasul 4 sau 6;
  - din pasul 4 (și M3), Form Requests trebuie să verifice că `account_id`, `counter_account_id` și `category_id` aparțin utilizatorului;
  - migrația de date pentru categoriile implicite folosește lista din cod (se schimbă dacă lista se schimbă);
  - endpoint-urile autentificate nu au o limită de rată generală.
- Întrebări deschise / propuneri de modificare a docs:
  - `docs/domeniu.md` §1: soldul de deschidere al unui cont poate fi 0 (excepție de la „sumele stocate sunt pozitive”); §3: lista de iconițe și culori și faptul că tipul categoriei e fix.

## M2 · Pasul 4 — API-ul de tranzacții · 2026-12-12
- Branch: `m2/pas-4-transactions-api` · commit `feat(m2): transactions API`
- Făcut:
  - tabelul `transactions` cu toate coloanele din §3, CHECK-uri (tipuri, sume > 0, transfer: două conturi diferite, sumă primită, fără categorie; cel mult o legătură recurență/rată), indexurile de idempotență și de performanță;
  - modelul `Transaction` (`BelongsToUser`, `MoneyCast`), `TransactionPolicy`, factory;
  - `TransactionConverter` (`app/Domain/Fx`): cotația BNR sau manuală și suma primită între monede; `AmountParser` (`app/Domain/Money`), geamănul PHP al `parseToMinor`;
  - `TransactionWriter`: moneda din cont, status din dată, FX la salvare, suma primită, reîncercarea `pending` la citire;
  - endpoint-uri `/api/v1/transactions`: listare cu filtre (perioadă, cont sursă sau destinație, categorie, tip, status, `q`) și paginare (50, max. 100), creare, afișare, editare parțială, ștergere;
  - regula `PlainText`; mascarea binding-urilor SQL și raportarea `QueryException` doar cu SQLSTATE;
  - `AmountOutOfRange` nu mai înlănțuie excepția brick/math (mesajul ei conține valoarea);
  - `tests/Fixtures/TransactionsTable.php` eliminat, testele de conturi și categorii folosesc tranzacții reale.
- Teste: 404 Pest, 143 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - validare: `TransactionsTest` › „checks the fields, with Romanian messages” (categorie de alt tip, fără categorie, transfer cu categorie, același cont, fără cont destinație) și „validates the whole transaction after a partial edit”;
  - §9: `TransactionsTest` › „converts 49,99 EUR from 2027-01-06 at 4,9750 into 24870”;
  - izolare: `assertIsolated` pe GET, PATCH și DELETE; listare și filtre cu ID-urile altui utilizator; contul, contul destinație și categoria altui utilizator dau 422 la creare și la editare; `user_id` din payload ignorat.
- Note din revizie: blocante rezolvate:
  - suma primită a unui transfer se calcula cu un curs `pending` (vechi) și nu se mai corecta; acum dă 422 și cere suma;
  - erorile SQL puteau scrie în log sume și descrieri; acum binding-urile sunt mascate, se loghează doar SQLSTATE-ul, iar textele care nu sunt UTF-8 valid sau conțin caractere de control dau 422;
  - un curs manual uriaș dădea 500 și o sumă în log; acum cursul e plafonat, depășirea dă 422 și excepția nu mai conține valoarea.

  Neblocante:
  - o tranzacție manuală viitoare rămâne `planned` + `fx_estimated` după ce data trece (se recalculează doar la editare); de tratat în M3 (materializare) și M4 (confirmare), inclusiv pentru `source = manual`;
  - un transfer viitor între monede are suma primită calculată cu cursul estimat, fără recalculare la confirmare;
  - `amount_base_minor` poate fi 0 (o sumă mică în valută rotunjită la 0 lei), abatere minoră de la §1 („sume pozitive”);
  - factory-ul de tranzacții presupune RON (`fx_rate = 1`); pentru conturi în valută trebuie o stare dedicată;
  - endpoint-urile autentificate tot nu au o limită de rată generală; acum un GET pe tranzacții poate declanșa apeluri BNR (limitate la un fișier la 30 de minute, cu memoizare pe request);
  - căutarea nu ignoră diacriticele (ar cere extensia `unaccent`);
  - `ResourceUsage` face încă N+1 în listele de conturi și categorii (pasul 6).
- Întrebări deschise / propuneri de modificare a docs:
  - `docs/domeniu.md` §3: indexul unic e pe (`recurring_rule_id`, `occurred_on`), dar §4 („Mutarea datei”) cere `scheduled_on`; de aliniat înainte de M3;
  - `docs/domeniu.md` §9: „cursul fixture EUR e 4,9750 pentru 2027-01-06” e cursul din 2027-01-05 (Bobotează nu are publicare BNR); rezultatul 24870 nu se schimbă;
  - `docs/domeniu.md` §1: `amount_base_minor` poate fi 0; §2: cum se stabilește status-ul tranzacțiilor manuale și suma primită la transferuri (deciziile de mai sus).

## M2 · Pasul 5 — UI-ul de tranzacții · 2026-12-12
- Branch: `m2/pas-5-transactions-ui` · commit `feat(m2): transactions UI`
- Făcut:
  - **T1:** listă grupată pe zile cu totalul zilei, grupuri „Urmează” cu contur punctat, căutare, filtre-chip (Perioadă, Cont, Categorie, Tip), „Încarcă mai multe”; pe desktop, tabel cu secțiunile Planificat/Confirmat și rezumat; stările de încărcare (skeleton), gol, fără rezultate, eroare; mod întunecat;
  - **T2:** bottom sheet de pe ＋, cu tab-urile Cheltuială/Venit/Transfer, suma primul câmp (`inputmode="decimal"`), grid de categorii, cont, dată, comerciant sau descriere, notă;
  - **T3:** detaliu, cu echivalentul în lei și cursul (BNR, manual, estimat, provizoriu sau lipsă), editare în același sheet (tipul blocat), ștergere cu dialog de confirmare;
  - **T4:** transfer, iar la monede diferite suma primită e precompletată cu cursul BNR și poate fi modificată;
  - **backend:** `GET /api/v1/fx/rate`, plus `meta.summary` și `meta.day_totals` pe listă;
  - **frontend comun:** `lib/dates.ts` („azi” în `users.timezone`, etichete `date-fns` ro), `lib/fx.ts` (conversie pe BigInt, identică cu serverul, și formatarea cursului); componentele dialog, sheet, tabs; `date-fns`.
- Teste: 418 Pest, 181 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - ≤ 4 tap-uri: `transactions.test.tsx` › „saves an expense in 2 taps after the amount: category, Salvează”;
  - stările goală și de încărcare: „shows the skeleton while loading”, „shows the empty state, which opens T2”, plus capturi la 390 px;
  - T3, echivalentul în lei și cursul: „shows the RON equivalent and the rate of a foreign-currency transaction” și `format.test.ts` › „T3 rate line”.
  - Verificat vizual în Chrome headless (T1 mobil și dark, T2, T4, T3 cu dialogul, T1 desktop la 1440 px), pe baza de test cu date sintetice; consola fără erori.
- Note din revizie: niciun blocant. Rezolvate: testul de izolare pentru `summary`/`day_totals` are acum date ale intrusului în aceeași zi; o sumă primită care s-ar rotunji la 0 nu se mai precompletează. Neblocante:
  - `GET /fx/rate` (și restul API-ului autentificat) nu are o limită de rată proprie; descărcările BNR sunt limitate la un fișier la 30 de minute;
  - căutarea `q` stă în URL (istoricul browserului, logurile de acces ale proxy-ului), ca și în API-ul din pasul 4; de decis dacă rămâne doar în starea componentei;
  - totalul zilei și „cheltuit” respectă filtrele active (ex. cu `kind=expense`, ziua arată doar cheltuielile);
  - cheltuielile în valută fără niciun curs (`pending`, `amount_base_minor` null) intră ca 0 în „cheltuit” și în totalul zilei, fără semnalare în UI;
  - la editarea unui transfer între monede cu curs manual pe sursă, precompletarea din T4 folosește cursul BNR, iar serverul cursul manual.
- Întrebări deschise / propuneri de modificare a docs:
  - mockup T3: „curs BNR 4,9750 din 6 ian 2027” afișează data tranzacției; UI-ul afișează data cursului (5 ian). De confirmat;
  - mockup T2: ordinea categoriilor din grid diferă (S4 alfabetic față de ordinea din mockup);
  - `docs/arhitectura.md` §3: componentele shadcn dialog, sheet și tabs.

## M2 · Pasul 6 — Soldurile conturilor · 2026-12-12
- Branch: `m2/pas-6-account-balances` · commit `feat(m2): account balances`
- Făcut:
  - `App\Domain\Money\AccountBalances`: o interogare agregată pentru toate conturile utilizatorului (deschidere + venituri − cheltuieli − transferuri trimise + transferuri primite în moneda destinației, doar `confirmed`, doar după `opening_date`, filtrat pe `user_id` în ambele tabele);
  - `App\Domain\Fx\LatestRates`: ultimul curs BNR pe monedă, o dată pe request;
  - `GET /accounts` (și show, store, update, archive, restore): `balance`, `balance_base`, `balance_fx`, iar în listă `meta.total` (suma conturilor active în lei, cursurile folosite, `complete`);
  - S3: soldul în moneda contului, „≈ … lei” pentru valută, „Total ≈ … lei · curs BNR …” sub listă; „Sold actual” din formularul de editare arată soldul calculat.
- Teste: 427 Pest, 182 Vitest, toate trec
- Criterii de acceptare: toate ✅
  - transferuri între monede: `AccountBalancesTest` › „moves a transfer between currencies with the amount sent and the amount received”;
  - o singură interogare: `AccountBalancesTest` › „computes every balance in one aggregated query” (8 conturi, exact 1 query în log);
  - plus: planificate și sărite excluse, granița `opening_date`, sold negativ, echivalent în lei și total (49,99 € × 4,9801 = 248,96 lei), total incomplet fără curs, izolare (inclusiv rândurile altui utilizator pe ambele ramuri ale interogării);
  - S3 verificat în Chrome headless la 390 px, pe baza de test, cu date sintetice.
- Note din revizie: niciun blocant. Rezolvate: testul de izolare acoperă și ramura transferului primit; totalul din datele mock ale testului de frontend; textul pentru totalul incomplet. Neblocante:
  - GET /accounts poate aștepta descărcarea BNR (cel mult o dată la 30 de minute, timeout 5 s) când cursul de azi nu e încă final;
  - `AccountResource` folosește soldul de deschidere dacă un apel viitor uită `withBalances` (azi toate trec prin el);
  - `currency_locked` și `deletable` (`ResourceUsage`) fac încă câteva interogări pe cont;
  - consecință a deciziei M2/6: un cont creat azi nu-și mișcă soldul cu tranzacțiile din aceeași zi; Demo M2 trebuie rulat cu tranzacții de după ziua creării conturilor.
- Întrebări deschise / propuneri de modificare a docs:
  - `docs/domeniu.md` §3 sau M2 pasul 6: regula „doar tranzacțiile de după `opening_date`”;
  - `docs/domeniu.md` §8: R adună toate tranzacțiile confirmate de dinainte de `start`, fără filtrul pe `opening_date`; de decis înainte de M4 dacă R aplică aceeași regulă (altfel soldurile din S3 și R pot diverge).

## Întrebări deschise

- Niciuna. Propuneri de modificare a docs (le aplică utilizatorul):
  - `docs/arhitectura.md` §1: „PHP 8.4+” în loc de „PHP 8.3+”;
  - `docs/arhitectura.md` §3: uneltele de build aprobate la M1/1, pachetele implicite ale scheletului și imaginile Docker de mai sus;
  - `docs/arhitectura.md` §5: notă că `APP_URL` poate lipsi pe Render (fallback pe `RENDER_EXTERNAL_URL`);
  - `docs/arhitectura.md`: Have I Been Pwned (k-anonymity) ca serviciu extern pentru `Password::uncompromised()`;
  - `docs/design/tokens.md`: valorile dark aprobate la M1/1 și cele încă nedefinite (`income-subtle`, `warning-subtle*`, `primary-hover`, `badge-*`, `outline-border`).
