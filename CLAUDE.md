# CLAUDE.md — Reguli de dezvoltare și implementare („Rămas”)

> Claude Code citește automat acest fișier. Conține regulile care se aplică **în toate modulele**.
> Ce se construiește: `docs/README.md` (index), `docs/arhitectura.md`, `docs/domeniu.md`, `docs/module/M*.md`.

---

## 1. Cum lucrezi

1. **Strict pe module și pași, în ordine.** Lucrezi doar pe modulul indicat de utilizator, la pasul indicat.
2. **La începutul fiecărui pas:**
   - citești fișierul modulului și secțiunile din `docs/domeniu.md` indicate acolo;
   - scrii un plan scurt: fișiere atinse, migrații, endpoint-uri, ecrane, teste;
   - dacă pasul are ecrane UI, te uiți la mockup-ul corespunzător din `docs/design/` (după ID, ex. `D1`).
3. **La finalul fiecărui pas:**
   - rulezi `composer lint`, `composer stan`, `composer test`, `npm run typecheck`, `npm run lint`, `npm run test`;
   - scrii raportul: ce s-a făcut, ce teste trec, criteriile de acceptare bifate una câte una, întrebări deschise;
   - actualizezi `docs/PROGRESS.md`;
   - faci commit și **te oprești**. Aștepți „continuă”.
4. **Nu interpretezi specificația.** Regulile din `docs/domeniu.md` se implementează exact. Dacă o regulă ți se pare greșită, incompletă sau în conflict cu alta, sau cu mockup-ul, **te oprești**, explici problema și propui 1–2 variante. Nu alegi singur.
5. **Nu adaugi nimic în afara pasului curent:** funcționalități din module viitoare, refactorizări neanunțate sau librării care nu sunt în `docs/arhitectura.md`. Pentru orice librărie nouă ceri aprobare.
6. **Nu modifici fișierele din `docs/`**, cu excepția `docs/PROGRESS.md`. Dacă documentația trebuie schimbată, propui modificarea în raport.

## 2. Definition of Done (pentru fiecare pas)

- [ ] Toate criteriile de acceptare ale pasului sunt îndeplinite și verificate.
- [ ] Logica nouă de domeniu are teste unitare. Endpoint-urile noi au teste feature, **inclusiv testul de izolare** (utilizatorul B primește 404 pe resursele utilizatorului A).
- [ ] Linterele, type-check-ul și testele trec, local și în CI.
- [ ] UI-ul nou respectă mockup-ul (ID-urile din modul) și funcționează la 390 px lățime.
- [ ] Textele UI noi sunt în fișierul central de string-uri, în română, cu diacritice.
- [ ] `.env.example` e actualizat dacă au apărut variabile noi.
- [ ] `docs/PROGRESS.md` e actualizat și există commit.

## 3. Git

- Branch `main` = producție (Render face deploy automat). Lucrezi pe branch-uri `m{N}/pas-{K}-descriere`. Merge-ul îl face utilizatorul.
- Conventional Commits: `feat(m3): installment split algorithm`, `fix(m2): fx weekend lookup`, `test(m4): cycle summary scenarios`.
- Nu faci push și nu faci merge dacă nu ți se cere.
- Nu comiți `.env`, dump-uri de bază de date, extrase bancare sau poze de bonuri reale.

## 4. Reguli de cod

**General**
- Cod, identificatori, comentarii și commit-uri în **engleză**. Interfața în **română**.
- **Banii sunt întregi în subunități** (`*_minor`). Niciodată float, nicăieri. Detalii în `docs/domeniu.md` §1.
- Datele (fără oră) se tratează ca `date`, în fusul orar al utilizatorului. „Azi” înseamnă azi în `users.timezone`.

**Backend (Laravel)**
- Logica de domeniu stă în `app/Domain/{Money,Fx,Recurrence,Installments,Cycle,Import,Receipts}`, ca servicii pure, testabile fără HTTP.
- Controllerele sunt subțiri: validare în Form Requests, autorizare în Policies, output prin API Resources.
- Fiecare model al utilizatorului folosește trait-ul `BelongsToUser`, iar accesul trece prin Policy. **Nu există query fără scoping pe utilizator.**
- Toate ID-urile publice sunt ULID.
- Erorile API au format uniform: `{ "message": "...", "errors": { ... } }`. Mesajele pentru utilizator sunt în română.
- Rețeaua externă (BNR, AI, mail) trece doar prin servicii cu interfață, înlocuite în teste cu fake-uri. **Testele nu ating rețeaua.**

**Frontend (React + TS)**
- TypeScript `strict`, fără `any` neexplicat.
- Datele de la server se iau doar prin TanStack Query. Formularele folosesc react-hook-form + zod.
- Componentele UI vin din shadcn/ui, cu token-urile din `docs/design/tokens.md` mapate în Tailwind sau variabile CSS.
- Sumele afișate vin formatate de server (`formatted`), sau prin utilitarul comun de formatare. Fără `toFixed` pe bani.
- Mobile-first: fiecare ecran se verifică la 390 px. Câmpurile de sumă folosesc `inputmode="decimal"`.

## 5. Teste

- Backend: Pest. Unit pentru `app/Domain/*`, feature pentru endpoint-uri. Baza de test e Postgres (ca în producție), nu SQLite.
- Frontend: Vitest pentru utilitare (bani, date, parsare), plus teste de componente doar pentru formularele critice.
- Scenariile numerice din `docs/domeniu.md` sunt **teste obligatorii**, cu valorile exacte.
- Fixture-urile sunt sintetice: XML BNR, CSV-uri bancare inventate, JSON de bon simulat.

## 6. Securitate și date personale

- Nu loghezi niciodată sume, descrieri de tranzacții, conținut de bonuri sau CSV-uri, parole sau token-uri. Logurile conțin doar ID-uri și coduri de eroare.
- Pozele de bonuri și fișierele CSV nu se stochează. Fișierele temporare se șterg în `finally`.
- Răspunsurile API cu date financiare au `Cache-Control: no-store`.

## 7. Comenzi standard

Le creezi în M1 și le menții:

| Comandă | Ce face |
|---|---|
| `composer lint` | Pint, în modul check |
| `composer stan` | Larastan |
| `composer test` | Pest |
| `npm run typecheck` | `tsc --noEmit` |
| `npm run lint` | ESLint |
| `npm run test` | Vitest |
| `docker compose up` | mediul local: app, Postgres, Mailpit |

## 8. Unelte Claude Code din repo

Configurația din `.claude/` face regulile de mai sus executabile. Nu o modifici (o schimbă doar utilizatorul).

### Fluxul unui pas
1. `/pas M{N} {K}`: verifică progresul, citește modulul și domeniul, creează branch-ul, scrie planul.
2. Implementezi, folosind skill-urile de mai jos după caz.
3. `/verifica` oricând vrei să rulezi toate verificările.
4. `/incheie-pas`: verificări, revizie de domeniu și securitate, Definition of Done, `PROGRESS.md`, commit, oprire.

### Skills (`.claude/skills/`)
| Skill | Cine îl pornește | Pentru |
|---|---|---|
| `pas` | utilizatorul | începutul unui pas |
| `incheie-pas` | utilizatorul | sfârșitul unui pas |
| `verifica` | oricine | cele 6 comenzi din §7 |
| `bani` | Claude, automat | sume, monede, BNR, rate, „Disponibil” |
| `api-endpoint` | Claude, automat | rute `/api/v1`, izolare, teste |
| `ecran` | Claude sau `/ecran D1` | ecrane din mockup |
| `scenariu-domeniu` | Claude, automat | scenarii numerice din `domeniu.md` ca teste |

### Subagenți (`.claude/agents/`)
- `revizor-domeniu`: diff-ul față de `docs/domeniu.md` și regulile banilor. Read-only.
- `revizor-securitate`: izolare, loguri, fișiere, antete, secrete. Read-only.

### Hook-uri (`.claude/hooks/`)
- `protect-files.sh`: blochează scrierea în `docs/` (în afară de `PROGRESS.md`), în `.env` și în `.claude/`.
- `guard-bash.sh`: blochează commit pe `main`, `git add` cu secrete și `migrate:fresh` pe baza de date de producție.
- `format-and-check.sh`: rulează Pint/Prettier pe fișierul editat și semnalează bani ca float.

Dacă un hook te blochează, nu încerca să-l ocolești: citește mesajul, corectează sau întreabă utilizatorul.
