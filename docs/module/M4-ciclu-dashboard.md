# M4 — Ciclul financiar, „Cât îmi rămâne”, prognoză și rapoarte

| | |
|---|---|
| **Efort** | ~12 h |
| **Interval** | 18 – 29 ian 2027 |
| **Deadline** | **vineri, 29 ianuarie 2027** |
| **Depinde de** | M3 |
| **Citește înainte** | `docs/domeniu.md` §6, §8, §9 (tot) |
| **Ecrane** | D1, D2, D3, P1, P2, Rp1 |

**Obiectiv:** inima aplicației. Imediat după salariu, utilizatorul vede cât îi rămâne cu adevărat, cât poate cheltui pe zi și ce urmează.

---

### Pasul 1 — `CycleResolver`

**Implementezi:** `app/Domain/Cycle/CycleResolver`, conform §6.

**Criterii de acceptare** (teste):
- `calendar`;
- `salary` fără regulă de salariu;
- salariul încasat cu 2 zile mai devreme (vineri 08.01 pentru ziua 10);
- încasat cu 3 zile mai târziu;
- încasat cu 6 zile diferență (se ignoră);
- `salary_day = 31` în februarie;
- `next` și `previous` sunt consistente;
- scenariul §9 dă ciclul 2027-01-08 – 2027-02-09.

### Pasul 2 — `CycleSummary`

**Implementezi:** `app/Domain/Cycle/CycleSummary`, care calculează exact R, I, E, S, P, X, Disponibil, Disponibil + X și Buget pe zi (§8), plus `GET /api/v1/cycles/current` și `GET /api/v1/cycles/{start}`.

**Criterii de acceptare:**
- **scenariul canonic §9 dă exact** 3.152,36, 4.352,36 și 116,75;
- plus minimum 5 scenarii suplimentare, scrise de mână:
  - fără report;
  - disponibil negativ (buget pe zi = 0);
  - cheltuieli plătite cu cardul de credit + rambursarea lui (neutră);
  - retragere din economii;
  - FX `pending`;
- agregarea se face în SQL (fără încărcarea tranzacțiilor în memorie).

### Pasul 3 — Dashboard-ul

**Implementezi:**
- **D1** conform mockup-ului: ciclul, bara de progres, cifra mare, bugetul pe zi, linia „dacă încasezi tot”, defalcarea, „Urmează în ciclu”, cardurile „De confirmat”, „Datorii” și „Îmi permit?”, starea goală și varianta negativă;
- **D2** (explicația formulei cu cifrele reale).

**Criterii de acceptare:**
- cu datele din §9 (seeder `CanonicalScenarioSeeder`), D1 arată identic cu mockup-ul;
- starea goală apare pentru un utilizator fără venituri în ciclu.

### Pasul 4 — Prognoza și simulatorul

**Implementezi:**
- `GET /api/v1/forecast?cycles=3`: pentru fiecare ciclu, venitul așteptat, angajatul (defalcat: recurente, rate, economii) și liberul;
- `POST /api/v1/forecast/simulate`, cu preț, rate, mod și avans, **fără nicio scriere în DB**, folosind același cod de împărțire ca planurile reale;
- ecranele **P1** și **P2**, cu butonul „Salvează ca plan de rate”, care deschide T2 precompletat.

**Criterii de acceptare:**
- pe scenariul §9: liberul ciclului următor e 3.095,01, iar cu simulatorul 2.845,01;
- test care verifică faptul că `simulate` nu scrie nimic (numărul de rânduri e neschimbat).

### Pasul 5 — Rapoarte

**Implementezi:** `GET /api/v1/reports/cycle/{start}` (cheltuieli pe categorii, diferența față de ciclul anterior, top 5 comercianți, partea `source = installment`) și ecranul **Rp1**, cu selector de ciclu.

**Criterii de acceptare:**
- totalurile din rapoarte sunt egale cu E din `CycleSummary` pentru același ciclu (test);
- graficul e lizibil pe mobil.

### Pasul 6 — Istoric și performanță

**Implementezi:**
- **D3**: lista ciclurilor anterioare, iar tap-ul deschide D1 read-only;
- indexurile din §3;
- `PerformanceSeeder`, cu 2 ani de date (~3.000 de tranzacții, 10 reguli, 4 planuri).

**Criterii de acceptare:**
- dashboard-ul răspunde în < 300 ms local, pe datele din `PerformanceSeeder` (măsurat și raportat);
- fără N+1 (verificat cu `preventLazyLoading`).

---

## Demo M4

1. Imediat după ce confirmi salariul, dashboard-ul arată cât îți rămâne după chirie, rate, abonamente și economii, plus bugetul pe zi.
2. „Cum se calculează?” explică cifra, rând cu rând.
3. În simulator, un telefon de 3.000 lei în 12 rate îți arată pe loc cât scade disponibilul pe ciclurile următoare. Apeși „Salvează ca plan de rate”.
