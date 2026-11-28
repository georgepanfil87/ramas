# M1 — Fundament, autentificare și deploy

| | |
|---|---|
| **Efort** | ~12 h |
| **Interval** | 30 nov – 11 dec 2026 |
| **Deadline** | **vineri, 11 decembrie 2026** |
| **Depinde de** | mockup-ul și `docs/design/tokens.md` completate |
| **Citește înainte** | `CLAUDE.md`, `docs/arhitectura.md` (tot), `docs/domeniu.md` §3 (doar `users`) |
| **Ecrane** | A1, A2, A3, A4, S1 (shell), S2 (doar câmpurile de ciclu), bara de navigare |

**Obiectiv:** un schelet funcțional, deployat pe Render de la început, cu autentificare completă și baza multi-tenant. Fără funcționalități de buget.

---

### Pasul 1 — Scaffold

**Implementezi:**
- proiect Laravel nou, cu React + TS în `resources/js` prin `laravel-vite-plugin`;
- Tailwind, shadcn/ui (inițializat cu token-urile din `docs/design/tokens.md`);
- ESLint, Prettier, Pint, Larastan, Pest, Vitest;
- comenzile standard din `CLAUDE.md` §7;
- ruta catch-all Blade pentru SPA (exclude `/api`, `/sanctum`, `/up`);
- structura de foldere din `docs/arhitectura.md` §4, `.env.example`, `README.md` (cum rulezi local), `docs/PROGRESS.md`.

**Criterii de acceptare:**
- `npm run dev` + `php artisan serve` afișează o pagină React cu fontul și culorile din tokens;
- toate comenzile standard rulează fără erori;
- o rută necunoscută (ex. `/orice`) servește SPA-ul, iar `/api/orice` întoarce 404 JSON.

### Pasul 2 — Docker și mediul local

**Implementezi:**
- `Dockerfile` multi-stage: Node pentru build-ul Vite, apoi imaginea PHP-FPM + Nginx, `composer install --no-dev --optimize-autoloader`;
- entrypoint: `config:cache`, `route:cache`, `view:cache`, `migrate --force`, ascultare pe `$PORT`;
- `docker-compose.yml` pentru dezvoltare (app, Postgres, Mailpit);
- loguri pe `stderr`, `TrustProxies` pentru toate proxy-urile.

**Criterii de acceptare:**
- `docker compose up` pornește aplicația local, cu migrațiile rulate automat;
- `/up` răspunde 200;
- imaginea de producție nu conține `node_modules` sau dependențele de dev.

### Pasul 3 — Deploy timpuriu

**Implementezi:**
- `render.yaml`: Web Service Docker, regiune Frankfurt, `healthCheckPath: /up`, secretele cu `sync: false`;
- instrucțiuni în `README.md` pentru crearea proiectului Neon (regiune UE, connection string pooled cu `sslmode=require`) și pentru setarea variabilelor pe Render;
- variabilele de producție din `docs/arhitectura.md` §5.

**Criterii de acceptare:**
- utilizatorul face deploy urmând doar `README.md`;
- URL-ul `https://...onrender.com` servește pagina React;
- migrațiile au rulat pe Neon.

> Aici Claude Code **se oprește** și așteaptă confirmarea utilizatorului că deploy-ul a reușit.

### Pasul 4 — Autentificare (backend)

**Implementezi:**
- Sanctum SPA (cookie): `register`, `login`, `logout`, `me`, verificare email (link semnat), retrimiterea emailului (throttle 1/min), resetare parolă;
- parolă minim 10 caractere și `Password::uncompromised()`;
- throttling: login 5/min per email+IP, register 3/min per IP, reset 3/min;
- mail prin SMTP din `.env`, cu template-uri de email în română;
- câmpurile `users` din `domeniu.md` §3.

**Criterii de acceptare:**
- teste feature pentru fiecare flux, inclusiv login greșit, throttling, link de verificare expirat;
- un utilizator neverificat primește 403 pe rutele protejate;
- emailurile ajung în Mailpit local.

### Pasul 5 — Shell-ul frontend și ecranele de auth

**Implementezi:**
- router, providers (TanStack Query), clientul API (`/sanctum/csrf-cookie`; 401 → login; 419 → reîmprospătează CSRF și reîncearcă o dată);
- ecranele **A1–A4**, conform mockup-ului;
- layout protejat cu bara de navigare (mobil) și sidebar (desktop). Intrările fără ecran încă duc la o pagină „În curând”;
- ecranul **S1** (meniul Mai mult, cu intrările existente);
- fișierul `strings/ro.ts`.

**Criterii de acceptare:**
- fluxul complet: cont nou → email → verificare → login → layout protejat → logout;
- erorile de validare de pe server apar sub câmpuri, în română;
- ecranele arată ca în mockup la 390 px și la 1440 px.

### Pasul 6 — Baza multi-tenant, setările și CI

**Implementezi:**
- trait-ul `BelongsToUser`, ULID-uri, Policy de bază;
- helper de test `assertIsolated()`, care verifică 404 pentru alt utilizator;
- endpoint-ul `PATCH /api/v1/settings` (`salary_day`, `cycle_mode`, `include_carryover`, `timezone`) și ecranul **S2**, doar cu aceste câmpuri;
- `.github/workflows/ci.yml`, cu toate verificările din `CLAUDE.md` §7 și un serviciu Postgres.

**Criterii de acceptare:**
- validarea `salary_day` (1–31) și `timezone` (din lista IANA);
- testul de izolare pe settings;
- CI-ul e verde pe un PR de test.

---

## Demo M1

1. Deschizi URL-ul public pe telefon, îți faci cont și primești emailul de verificare.
2. După verificare te loghezi și ajungi în layout-ul cu bara de navigare.
3. În Setări pui ziua de salariu pe 10.
4. Faci un commit mic: CI-ul trece, iar Render face redeploy automat.
