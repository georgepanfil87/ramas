# M2 — Bani, monede, conturi, categorii, tranzacții

| | |
|---|---|
| **Efort** | ~15 h |
| **Interval** | 14 – 23 dec 2026 |
| **Deadline** | **miercuri, 23 decembrie 2026** |
| **Depinde de** | M1 |
| **Citește înainte** | `docs/domeniu.md` §1, §2, §3 |
| **Ecrane** | T1, T2 (fără toggle-ul de rate și fără „Scanează bon”), T3, T4, S3, S4 |

**Obiectiv:** utilizatorul își poate înregistra manual veniturile, cheltuielile și transferurile, în orice monedă, cu conversie corectă în lei.

---

### Pasul 1 — Stratul de bani

**Implementezi:**
- `app/Domain/Money`: value object peste `brick/money`, cast Eloquent pentru perechea `*_minor` + `currency`, helper de serializare API (§1);
- `resources/js/lib/money.ts`: parsare și formatare, conform §1.

**Criterii de acceptare:**
- teste de parsare (`1.234,56`, `1234.56`, `1234`, `12,345` respins, `-5` respins, `0` respins, text respins);
- teste de formatare (RON, EUR, sume mari, zecimale);
- test de rotunjire `HALF_UP`.

### Pasul 2 — Serviciul FX BNR

**Implementezi:**
- tabelul `fx_rates`;
- `BnrClient` (interfață + implementare HTTP + fake);
- parserul XML, cu aplicarea `multiplier`;
- `FxService::rateFor(currency, date)`, cu regula de selecție, alegerea fișierului (10 zile sau anual), fallback-ul `pending` și cursul manual (§2).

**Criterii de acceptare:**
- teste cu fixture-uri XML locale pentru: zi lucrătoare, weekend (ia vinerea), sărbătoare, HUF cu `multiplier` 100, dată veche (fișier anual), BNR indisponibil (`pending`);
- niciun test nu atinge rețeaua.

### Pasul 3 — Conturi și categorii

**Implementezi:**
- CRUD API pentru `accounts` și `categories`, cu arhivare în loc de ștergere pentru resursele folosite;
- categoriile implicite (§3), create la înregistrare;
- ecranele **S3** și **S4**.

**Criterii de acceptare:**
- moneda unui cont nu se mai poate schimba după ce contul are tranzacții (eroare clară);
- arhivatele nu apar în selectoare, dar apar în istoric;
- teste de izolare.

### Pasul 4 — API-ul de tranzacții

**Implementezi:**
- CRUD pentru `income`, `expense` și `transfer` (inclusiv între monede, cu `counter_amount_minor`);
- conversie FX la salvare (§2);
- filtre: perioadă, cont, categorie, tip, status, text în descriere și comerciant;
- paginare, Policies;
- `Cache-Control: no-store` pe răspunsuri.

**Criterii de acceptare:**
- validare: categoria trebuie să corespundă tipului (income/expense), transferul cere două conturi diferite și nu are categorie;
- tranzacția de 49,99 EUR din 2027-01-06 cu curs 4,9750 are `amount_base_minor = 24870` (§9);
- teste de izolare, inclusiv pe conturile și categoriile referite (nu poți folosi contul altui utilizator).

### Pasul 5 — UI-ul de tranzacții

**Implementezi:**
- **T1**: lista grupată pe zile, cu total pe zi, filtre și căutare; tabel pe desktop;
- **T2**: adăugarea rapidă (bottom sheet de pe ＋), cu suma primul câmp, grid de categorii, contul implicit = ultimul folosit, data implicită = azi;
- **T3**: detaliu, editare, ștergere cu confirmare;
- **T4**: transfer.

**Criterii de acceptare:**
- adăugarea unei cheltuieli pe mobil se face în ≤ 4 tap-uri după introducerea sumei;
- stările goală și de încărcare (skeleton) conform mockup-ului;
- T3 afișează echivalentul în lei și cursul pentru valută.

### Pasul 6 — Soldurile conturilor

**Implementezi:**
- soldul unui cont = sold de deschidere + fluxurile `confirmed` (venituri +, cheltuieli −, transferuri ±, în moneda contului);
- afișarea în **S3**, în moneda contului și în RON (la ultimul curs).

**Criterii de acceptare:**
- teste pe solduri cu transferuri între monede;
- soldurile se calculează într-o singură interogare agregată pe toate conturile.

---

## Demo M2

1. Adaugi salariul de 6.500 lei, o cheltuială Kaufland de 230,45 lei pe card și o cheltuială de 49,99 EUR pe contul Revolut în EUR. Vezi echivalentul în lei și cursul BNR din ziua respectivă.
2. Transferi 500 lei în contul de economii.
3. În Conturi, toate soldurile sunt corecte.
