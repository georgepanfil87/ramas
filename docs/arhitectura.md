# Arhitectură și decizii tehnice

## 1. Decizii fixate

| Subiect | Decizie |
|---|---|
| Utilizatori | Aplicație **publică**, conturi separate. Fiecare utilizator își vede doar propriile date. |
| Frontend | **React + Vite + TypeScript**, în `resources/js` al proiectului Laravel (prin `laravel-vite-plugin`). |
| Backend | **Laravel** (ultima versiune stabilă), **PHP 8.4+**, API REST JSON sub `/api/v1`. |
| Arhitectură | **Un singur serviciu Docker** pe Render: Laravel servește API-ul și SPA-ul React (rută catch-all spre un view Blade care montează React). Același domeniu, deci fără CORS. |
| Autentificare | **Laravel Sanctum, SPA cookie-based** (sesiune + CSRF), plus verificare email și resetare parolă. |
| Bază de date | **PostgreSQL pe Neon (plan gratuit)**, regiune UE (Frankfurt), conexiune SSL. |
| Hosting | **Render**, Web Service de tip Docker, regiune **Frankfurt**. |
| Monede | Multi-monedă. Moneda de bază e **RON**. Conversia se face la **cursul BNR** din data tranzacției. |
| Bonuri | Scanare cu un **API AI cu viziune**. **Poza nu se stochează niciodată.** Utilizatorul confirmă mereu datele extrase. |
| Import | **Import CSV** cu mapare generică de coloane, preseturi salvate per utilizator și detectare de duplicate. |
| Nume | **Rămas**. Slug, domeniu și identificatori tehnici: `ramas` (fără diacritice). `APP_NAME="Rămas"`. |
| UI | Mockup din Claude Design (`docs/design/`), implementat cu Tailwind + shadcn/ui. |

## 2. Constrângeri de platformă și consecințe în design

Render, planul gratuit (sau Starter):

- **Discul e efemer.** Nimic din ce se scrie pe filesystem nu supraviețuiește unui deploy sau restart. Prin urmare:
  - sesiunile, cache-ul și rate-limiter-ul folosesc driverul `database`;
  - nu se salvează fișiere (bonuri, CSV-uri, exporturi). Totul se procesează în memorie sau în fișiere temporare șterse imediat;
  - logurile merg pe `stderr`.
- **Nu există shell/SSH pe planul gratuit.** Migrațiile rulează automat la pornirea containerului (`php artisan migrate --force` în entrypoint). Nu te baza pe `tinker` sau pe comenzi manuale în producție.
- **Nu există scheduler/cron în același serviciu** (cron jobs sunt servicii separate, plătite). Prin urmare **nicio funcționalitate nu depinde de cron**:
  - recurențele și ratele se materializează **leneș (lazy)**, la cerere (`domeniu.md` §4);
  - cursurile BNR se descarcă la cerere și se cache-uiesc în DB (`domeniu.md` §2).
- **Nu există worker de cozi.** `QUEUE_CONNECTION=sync`. Emailurile și apelurile AI sunt sincrone, cu timeout-uri explicite.
- **Planul gratuit adoarme după 15 minute de inactivitate**, iar primul request poate dura până la un minut. E acceptabil în dezvoltare. Înainte de lansarea publică se trece pe un plan plătit (M6).
- **Render e în spatele unui proxy.** Configurează `TrustProxies` pentru toate proxy-urile, ca URL-urile generate să fie `https`. Containerul ascultă pe `$PORT`.
- **Neon:** folosește connection string-ul *pooled*, cu `sslmode=require`. Și Neon poate intra în sleep: setează un timeout de conectare rezonabil și un mesaj de eroare clar.

## 3. Stack și librării permise

Orice librărie în afara acestei liste necesită aprobare.

**Backend:** `laravel/framework`, `laravel/sanctum`, `brick/money`, `pestphp/pest`, `pestphp/pest-plugin-laravel`, `laravel/pint`, `larastan/larastan`. Din scheletul Laravel, doar pentru dezvoltare și teste: `fakerphp/faker`, `mockery/mockery`, `nunomaduro/collision`.

**Frontend:** `react`, `react-dom`, `react-router`, `@tanstack/react-query`, `react-hook-form`, `zod`, `@hookform/resolvers`, `tailwindcss`, shadcn/ui (cu dependențele lui Radix), `lucide-react`, `recharts`, `date-fns`, `vite-plugin-pwa` (din M6), `vitest`, `@testing-library/react`, `eslint`, `prettier`, `@playwright/test` (din M6).

**Unelte frontend (build, tipuri, lint, teste):** `vite`, `laravel-vite-plugin`, `@vitejs/plugin-react`, `@tailwindcss/vite`, `typescript`, `@types/react`, `@types/react-dom`, `@eslint/js`, `typescript-eslint`, `eslint-plugin-react-hooks`, `jsdom`. Dependențele shadcn/ui: `radix-ui`, `class-variance-authority`, `clsx`, `tailwind-merge`, `tw-animate-css`.

**Infrastructură:** imagine PHP de producție cu PHP-FPM + Nginx (`serversideup/php:8.6-fpm-nginx`), Node doar în stage-ul de build (`node:24-alpine`). Doar local, în `docker-compose.yml`: `postgres:17-alpine`, `axllent/mailpit`.

**Servicii externe:** BNR (cursuri, din M2), furnizorul AI pentru bonuri (din M5), SMTP, Have I Been Pwned (`Password::uncompromised()` la înregistrare și la resetarea parolei; se trimit doar primele 5 caractere ale hash-ului SHA-1, k-anonymity).

## 4. Structura repo-ului

```
/
├── CLAUDE.md
├── Dockerfile
├── docker-compose.yml
├── render.yaml
├── .github/workflows/ci.yml
├── app/
│   ├── Domain/{Money,Fx,Recurrence,Installments,Cycle,Import,Receipts}/
│   ├── Http/{Controllers/Api/V1,Requests,Resources}/
│   ├── Models/
│   └── Policies/
├── database/{migrations,seeders,factories}/
├── resources/
│   ├── views/app.blade.php        # montează SPA-ul
│   └── js/
│       ├── app/                   # router, providers, layout
│       ├── features/{auth,dashboard,transactions,recurring,installments,forecast,reports,import,receipts,settings}/
│       ├── components/ui/         # shadcn
│       ├── lib/{api,money,dates}.ts
│       └── strings/ro.ts
├── tests/{Unit,Feature}/
└── docs/
```

## 5. Variabile de mediu (minimum)

| Variabilă | Valoare / notă |
|---|---|
| `APP_ENV`, `APP_KEY`, `APP_URL` | `APP_URL` e `https://...`; pe Render poate lipsi: aplicația folosește `RENDER_EXTERNAL_URL`. Se setează doar pentru un domeniu propriu. |
| `DB_URL` | Neon pooled, `?sslmode=require` |
| `SESSION_DRIVER` | `database` |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_DOMAIN` | |
| `SANCTUM_STATEFUL_DOMAINS` | |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `sync` |
| `LOG_CHANNEL` | `stderr` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | furnizor SMTP la alegere |
| `BNR_TIMEOUT_SECONDS` | `5` |
| `RECEIPT_AI_PROVIDER`, `RECEIPT_AI_API_KEY`, `RECEIPT_AI_MODEL` | din M5 |
| `RECEIPT_AI_TIMEOUT_SECONDS` | `30`, din M5 |
| `RECEIPT_SCANS_PER_DAY` | `20`, din M5 |
| `CSV_MAX_KB` | `2048`, din M5 |
| `CSV_MAX_ROWS` | `5000`, din M5 |
