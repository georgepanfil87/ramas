# M3 — Recurențe și rate

| | |
|---|---|
| **Efort** | ~15 h |
| **Interval** | 4 – 15 ian 2027 |
| **Deadline** | **vineri, 15 ianuarie 2027** |
| **Depinde de** | M2 |
| **Citește înainte** | `docs/domeniu.md` §3, §4, §5, §7, §9 (secțiunile „Inbox” și „Rate”) |
| **Ecrane** | R1, R2, C1, C2, T2 (toggle-ul „Plătit în rate”), I1, I2, I3 |

**Obiectiv:** cheltuielile și veniturile recurente și ratele se generează automat, fără cron, iar utilizatorul confirmă ce trebuie confirmat.

---

### Pasul 1 — Motorul de recurență

**Implementezi:** `app/Domain/Recurrence`, serviciu pur care generează datele conform §4.

**Criterii de acceptare** (teste):
- `monthly` pe 31 începând cu ianuarie dă 31.01, 28.02, 31.03, 30.04;
- `monthly` pe 31 într-un an bisect dă 29.02;
- `yearly` pe 29.02 dă 28.02 în anii nebisecți;
- `monthly` cu `interval 3`;
- `weekly` duminica;
- `ends_on` e inclusiv;
- `starts_on` la mijlocul lunii dă prima ocurență ≥ `starts_on`.

### Pasul 2 — Regulile recurente și materializarea

**Implementezi:**
- CRUD API pentru `recurring_rules`, cu `scheduled_on` (§4);
- `OccurrenceMaterializer` (orizontul, idempotența, locking-ul, auto-confirmarea cu FX recalculat), plus apelarea lui din endpoint-urile listate în §4;
- semantica de editare și arhivare;
- constrângerea „o singură regulă `is_salary` activă”.

**Criterii de acceptare:**
- două apeluri `ensureFor` consecutive nu creează dubluri;
- test de concurență cu două procese sau tranzacții;
- editarea sumei nu atinge ocurențele confirmate sau restante;
- sumele variabile nu se auto-confirmă niciodată;
- teste de izolare.

### Pasul 3 — Planurile de rate

**Implementezi:** `app/Domain/Installments` + CRUD API pentru `installment_plans`, conform §5: împărțirea, cele două moduri, avansul, editarea, achitarea anticipată, datoria rămasă.

**Criterii de acceptare:**
- 1.000,00 / 3 = 333,34 + 333,33 + 333,33;
- 2.000,00 / 10 = 10 × 200,00;
- suma ratelor + avansul = prețul, exact, pentru 1.000 de combinații aleatorii (test de proprietate);
- editarea cu rate confirmate respectă §5;
- achitarea anticipată: ratele devin `skipped`, apare cheltuiala unică, iar planul nu mai generează nimic;
- datele Altex și IKEA din §9 dau exact: rămas 1.800,00 și 3.060,00, cost dobândă IKEA 180,00, ultimele rate 2027-09-15 și 2027-09-28.

### Pasul 4 — UI pentru recurențe și inbox

**Implementezi:**
- **R1** și **R2**;
- endpoint-ul de inbox (§7) cu acțiunile Confirmă, Sari peste, Mută data;
- ecranele **C1** și **C2**;
- badge-ul cu numărul de elemente în bara de navigare.

**Criterii de acceptare:**
- inbox-ul pe scenariul din §9 conține exact cele 2 elemente, în ordinea specificată;
- C2 arată diferența față de estimare;
- după confirmare, badge-ul se actualizează fără reload.

### Pasul 5 — UI pentru rate

**Implementezi:**
- în **T2**, comutatorul „Plătit în rate”, cu previzualizarea „N rate × X, ultima pe …”, calculată pe server (endpoint de preview, fără salvare);
- ecranele **I2** și **I3**.

**Criterii de acceptare:**
- previzualizarea din T2 și planul salvat dau aceleași cifre (același cod pe server);
- I2 arată stările plătit / urmează / viitor.

### Pasul 6 — Prezentarea datoriilor

**Implementezi:** ecranul **I1**, cu totalul, lista planurilor și graficul „cât se eliberează în fiecare lună”.

**Criterii de acceptare:**
- datoria totală din §9 e 4.860,00;
- graficul arată luna în care se termină fiecare plan;
- planurile achitate apar separat, ca „Încheiate”.

---

## Demo M3

1. Înregistrezi o cheltuială Altex de 2.000 lei, cu toggle-ul „Plătit în rate”: 10 rate fără dobândă, prima pe 15 ianuarie. Apar 10 rate de 200 lei.
2. Adaugi Netflix lunar (se auto-confirmă), chiria de 1.800 lei pe 1 ale lunii și utilitățile cu sumă variabilă.
3. Utilitățile apar în „De confirmat” și le confirmi cu 312,40 lei.
4. Achiți anticipat un plan de test și verifici că ratele rămase dispar din viitor.
