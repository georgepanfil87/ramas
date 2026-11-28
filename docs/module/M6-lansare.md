# M6 — Securitate, GDPR, PWA și lansare

| | |
|---|---|
| **Efort** | ~12 h |
| **Interval** | 15 – 26 feb 2027 |
| **Deadline** | **vineri, 26 februarie 2027** |
| **Depinde de** | M5 |
| **Citește înainte** | `CLAUDE.md` §6, `docs/arhitectura.md` §2 |
| **Ecrane** | O1, O2, O3, S6, X1, X2, X3, X4, modul întunecat (D1, T1) |

**Obiectiv:** aplicația e sigură, conformă și instalabilă pe telefon, gata să primească alți utilizatori.

---

### Pasul 1 — Securitate

**Implementezi:**
- headerele `Content-Security-Policy` (strict, fără `unsafe-inline` pentru scripturi), `Strict-Transport-Security`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` (camera doar `self`);
- cookie de sesiune `Secure`, `HttpOnly`, `SameSite=Lax`;
- revizuirea throttling-ului pe toate rutele sensibile;
- suita completă de teste IDOR: pentru **fiecare** endpoint cu ID, utilizatorul B primește 404;
- `composer audit` și `npm audit --omit=dev` în CI.

**Criterii de acceptare:**
- testul IDOR acoperă 100% dintre rutele cu parametru (generat din lista de rute, ca să nu se poată uita una);
- aplicația funcționează cu CSP-ul activ.

### Pasul 2 — GDPR

**Implementezi:**
- paginile „Politica de confidențialitate” și „Termeni și condiții”, **ca șabloane cu placeholdere marcate `[DE COMPLETAT]`**. Claude Code nu redactează text juridic final. Șabloanele menționează: datele colectate, scopul, găzduirea în UE (Render Frankfurt, Neon UE), procesarea bonurilor de către furnizorul AI (fără stocarea imaginii), drepturile utilizatorului și contactul;
- `GET /api/v1/me/export`: arhivă ZIP generată în memorie, cu JSON complet și CSV pentru tranzacții;
- `DELETE /api/v1/me`: cere reintroducerea parolei și șterge în cascadă tot;
- ecranul **S6**.

**Criterii de acceptare:**
- după ștergere, niciun rând cu `user_id`-ul respectiv nu mai există în nicio tabelă (test pe toate tabelele);
- exportul conține toate entitățile utilizatorului.

### Pasul 3 — PWA

**Implementezi:**
- `vite-plugin-pwa`: manifest (nume, culori din tokens, iconițe 192/512/maskable);
- service worker care cache-uiește **doar shell-ul aplicației** (HTML, JS, CSS, fonturi, iconițe); **niciun răspuns `/api` nu se cache-uiește**;
- ecranul **X1** (offline);
- notificare „Versiune nouă disponibilă”.

**Criterii de acceptare:**
- aplicația se instalează pe Android (Chrome) și iOS (Safari, „Adaugă pe ecranul principal”);
- în DevTools, Cache Storage nu conține răspunsuri `/api`.

### Pasul 4 — Onboarding și finisaj UX

**Implementezi:**
- onboarding-ul **O1–O3** la primul login (`onboarded_at`), cu „Sari peste”;
- ecranele **X2–X4**;
- toast cu „Anulează” pentru ștergeri;
- empty states pe toate listele;
- modul întunecat (toggle în S2 + preferința sistemului);
- accesibilitate de bază: label-uri pe toate câmpurile, focus vizibil, contrast AA, `aria-live` pe cifra principală.

**Criterii de acceptare:**
- un utilizator nou parcurge O1–O3 și ajunge pe D1 cu datele introduse;
- Lighthouse Accessibility ≥ 90 pe D1 și T1.

### Pasul 5 — Pregătirea de producție

**Implementezi și documentezi** în `README.md`:
- backup: fereastra de restaurare oferită de planul Neon (verificată și notată), plus procedura `pg_dump` manuală;
- error tracking opțional (Sentry, plan gratuit), cu datele financiare filtrate din evenimente;
- monitorizare uptime pe `/up`;
- checklist pentru **trecerea serviciului Render pe un plan plătit** înainte de invitarea altor utilizatori;
- domeniu propriu, cu HTTPS și `APP_URL`, `SESSION_DOMAIN` și `SANCTUM_STATEFUL_DOMAINS` actualizate.

**Criterii de acceptare:** utilizatorul poate face restaurarea unui backup pe o bază de test urmând doar documentația.

### Pasul 6 — Testul E2E și lansarea

**Implementezi:**
- Playwright, rulat în CI pe aplicația pornită în Docker, pe fluxul: înregistrare (email interceptat din Mailpit) → onboarding → salariu → cheltuială în rate → dashboard, cu cifrele verificate;
- checklist de lansare și runbook în `README.md` (deploy, rollback la deploy-ul anterior pe Render, rotirea secretelor, restaurarea backup-ului).

**Criterii de acceptare:** E2E-ul e verde în CI, iar checklist-ul de lansare e bifat de utilizator.

---

## Demo M6

1. Instalezi aplicația pe ecranul principal al telefonului și creezi un cont nou de la zero: onboarding, salariu, cheltuieli fixe, o cumpărătură în rate, dashboard-ul.
2. Treci pe mod întunecat.
3. Exporți datele, apoi ștergi contul și verifici că nu mai rămâne nimic.
4. Aplicația e live pe domeniul tău.
