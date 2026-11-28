# Modelul de domeniu și regulile de calcul (sursa de adevăr)

> Regulile de aici se implementează **exact**. Orice neclaritate se semnalează, nu se interpretează (`CLAUDE.md` §1.4).

---

## §1 Bani

- Sumele se stochează ca **numere întregi în subunități** (`*_minor`, `bigint`): 1.234,56 lei = `123456`. **Niciodată float**, nici în DB, nici în PHP, nici în TS.
- Backend: `brick/money` pentru aritmetică și rotunjiri. Rotunjirea e `HALF_UP` peste tot.
- API-ul serializează banii ca `{ "amount_minor": 123456, "currency": "RON", "formatted": "1.234,56 lei" }`.
- Parsarea input-ului acceptă `1234,56`, `1.234,56`, `1234.56` și `1234`. Respinge: mai mult de 2 zecimale, valori negative, zero, text.
- Formatarea folosește `Intl.NumberFormat('ro-RO')`; sufixul e `lei` pentru RON și simbolul sau codul ISO pentru celelalte monede.
- Toate sumele stocate sunt **pozitive**. Sensul e dat de `kind` (income / expense / transfer).

## §2 Monede și cursul BNR

- Fiecare cont are o monedă. Fiecare tranzacție are `amount_minor` și `currency` (moneda originală), plus `fx_rate`, `fx_rate_date`, `fx_source` (`bnr` | `manual`), `fx_status` (`ok` | `pending`), `fx_estimated` și `amount_base_minor` (echivalentul în RON).
- Moneda tranzacției e moneda contului. Transferul între conturi cu monede diferite are și `counter_amount_minor`, în moneda contului destinație.
- Sursa cursului:
  - `https://www.bnr.ro/nbrfxrates10days.xml` (ultimele 10 zile);
  - `https://www.bnr.ro/files/xml/years/nbrfxrates{YYYY}.xml` (istoric pe an).
  - Atributul `multiplier` (ex. HUF, JPY = 100) se aplică la salvare: în `fx_rates` se stochează **cursul pentru 1 unitate**, `decimal(18,8)`.
- Regula de selecție: pentru o tranzacție din data D se ia **cel mai recent curs cu `rate_date <= D`** (acoperă weekendurile și sărbătorile).
- Dacă cursul nu e în DB: dacă D e în ultimele 10 zile, se descarcă fișierul de 10 zile, altfel fișierul anului lui D. Se face upsert pentru toate valutele și datele, apoi se reîncearcă. Timeout: `BNR_TIMEOUT_SECONDS`.
- Dacă BNR nu răspunde, tranzacția se salvează cu `fx_status = pending` și `amount_base_minor` calculat cu ultimul curs cunoscut (sau null, dacă nu există niciunul). Conversia se reîncearcă leneș la următoarea citire. Utilizatorul poate introduce și un curs manual (`fx_source = manual`), care nu mai e suprascris.
- **Tranzacțiile planificate din viitor** (D > azi) folosesc ultimul curs disponibil, cu `fx_estimated = true`. La confirmare (sau la materializare, când D ≤ azi) se recalculează cu regula de selecție, iar `fx_estimated` devine `false`.
- Calcul: `amount_base_minor = round_half_up(amount_minor × fx_rate)`.
- Pentru RON: `fx_rate = 1`, `fx_source = bnr`, iar `amount_base_minor = amount_minor`.

## §3 Entități

Toate tabelele de date ale utilizatorului au `user_id` (FK, `cascade on delete`) și ID public de tip **ULID**.

- **users**: `name`, `email`, `password`, `email_verified_at`, `base_currency` (fix `RON`), `salary_day` (1–31, implicit 1), `cycle_mode` (`salary` | `calendar`, implicit `salary`), `include_carryover` (bool, implicit `true`), `timezone` (implicit `Europe/Bucharest`), `onboarded_at`.
- **accounts**: `name`, `type` (`cash` | `current` | `credit_card` | `savings`), `currency`, `opening_balance_minor`, `opening_date`, `archived_at`.
- **categories**: `name`, `kind` (`income` | `expense`), `icon` (nume lucide), `color`, `archived_at`. Listă plată, fără subcategorii. O categorie folosită nu se șterge, se arhivează.
- **transactions**:
  - `account_id`, `counter_account_id` (doar la transfer), `category_id` (null la transfer);
  - `kind` (`income` | `expense` | `transfer`), `occurred_on` (date), `amount_minor`, `currency`, `counter_amount_minor`;
  - `fx_rate`, `fx_rate_date`, `fx_source`, `fx_status`, `fx_estimated`, `amount_base_minor`;
  - `status` (`planned` | `confirmed` | `skipped`);
  - `source` (`manual` | `recurring` | `installment` | `csv_import` | `receipt`);
  - `recurring_rule_id`, `installment_plan_id`, `installment_number`, `import_batch_id`, `import_hash`;
  - `description`, `merchant`, `notes`.
- **recurring_rules**: `name`, `kind`, `account_id`, `counter_account_id`, `category_id`, `amount_minor`, `currency`, `is_variable_amount`, `frequency` (`weekly` | `monthly` | `yearly`), `interval` (≥1), `day_of_month`, `weekday`, `month_of_year`, `starts_on`, `ends_on` (nullable), `auto_confirm`, `is_salary`, `archived_at`.
- **installment_plans**: `name`, `merchant`, `account_id`, `category_id`, `purchased_on`, `price_minor`, `currency`, `down_payment_minor` (implicit 0), `installments_count` (2–120), `mode` (`zero_interest` | `fixed_installment`), `installment_amount_minor` (doar la `fixed_installment`), `first_due_on`, `auto_confirm` (implicit `true`), `paid_off_on`.
- **fx_rates**: `currency`, `rate_date`, `rate`, `source`; unic pe (`currency`, `rate_date`). Tabel global, nu per utilizator.
- **import_presets**: `name`, `mapping` (json).
- **import_batches**: `account_id`, `status` (`preview` | `committed` | `reverted`), `parsed_rows` (json, șters după commit), `summary` (json).
- **categorization_rules**: `match_type` (`contains` | `equals`), `pattern` (case-insensitive, fără diacritice la comparare), `category_id`, `priority`.
- **receipt_scan_logs**: doar `user_id`, `status` și timestamp, folosit la rate limiting. **Fără imagine și fără conținutul bonului.**

**Constrângeri:**
- O tranzacție poate avea cel mult una dintre legăturile `recurring_rule_id`, `installment_plan_id`.
- Un utilizator are cel mult o regulă activă cu `is_salary = true`.
- Indexuri unice pentru idempotență:
  - (`recurring_rule_id`, `occurred_on`);
  - (`installment_plan_id`, `installment_number`);
  - (`user_id`, `account_id`, `import_hash`).
- Indexuri de performanță: (`user_id`, `occurred_on`), (`user_id`, `status`, `occurred_on`).

**Categorii implicite**, create la înregistrare:
- *Venituri:* Salariu, Bonusuri, Freelance, Chirii încasate, Dobânzi și dividende, Cadouri primite, Alte venituri.
- *Cheltuieli:* Locuință, Utilități, Alimente, Restaurante și livrări, Transport și combustibil, Mașină, Sănătate, Abonamente, Telefon și internet, Haine, Casă și electronice, Educație, Divertisment, Călătorii, Cadouri, Animale, Taxe și impozite, Alte cheltuieli.

## §4 Recurențe

- **Generarea datelor** e un serviciu pur (fără DB):
  - `monthly` cu `day_of_month` mai mare decât numărul de zile din lună se mută pe ultima zi a lunii;
  - `yearly` pe 29 februarie cade pe 28 februarie în anii nebisecți;
  - `weekly` folosește `weekday` (1 = luni … 7 = duminică);
  - `interval` = la câte perioade (ex. trimestrial = `monthly` cu `interval 3`);
  - prima dată e prima ocurență ≥ `starts_on`, iar generarea se oprește la `ends_on` (inclusiv).
- **Materializarea leneșă:** `OccurrenceMaterializer::ensureFor(User $user, Date $until)`:
  - orizontul e `max($until, sfârșitul ciclului curent + 3 cicluri)`;
  - creează tranzacțiile `planned` lipsă pentru toate regulile active și toate planurile de rate active;
  - e **idempotentă** (indexurile unice + `insertOrIgnore`) și rulează într-o tranzacție DB cu `lockForUpdate` pe rândul utilizatorului;
  - în același pas, elementele `planned` cu `auto_confirm = true` și `occurred_on <= azi` devin `confirmed`, cu FX recalculat (§2);
  - se apelează la începutul request-urilor pentru dashboard, tranzacții, inbox, prognoză, rapoarte, datorii.
- **Editarea unei reguli** afectează doar ocurențele `planned` cu `occurred_on >= azi`: acestea se șterg și se regenerează. Ocurențele `confirmed` și `skipped`, precum și restanțele `planned` (`occurred_on < azi`), nu se ating.
- **Arhivarea unei reguli** șterge ocurențele `planned` cu `occurred_on >= azi` și le păstrează pe celelalte.
- **Sumele variabile** (`is_variable_amount`): ocurența se generează cu suma din regulă (estimarea) și **nu se auto-confirmă niciodată**, indiferent de `auto_confirm`.
- **Mutarea datei** unei ocurențe planificate e permisă. Ocurența își păstrează legătura cu regula, iar indexul unic folosește data inițială: stocheaz-o în `scheduled_on` și pune indexul pe (`recurring_rule_id`, `scheduled_on`).
- **Salariul** e o regulă `income` cu `is_salary = true`.

## §5 Rate

- Cumpărătura în rate **nu creează o cheltuială cu prețul întreg**. Creează un `installment_plan` și N tranzacții `expense` planificate (`source = installment`, `installment_number` 1…N), una pe lună, începând cu `first_due_on`. Ziua se ajustează ca în §4.
- Dacă `down_payment_minor > 0`, se creează și o cheltuială `confirmed` cu avansul, la `purchased_on` (`source = installment`, `installment_number = 0`).
- **`zero_interest`:** S = `price − down_payment`. Rata de bază e `floor(S / N)`, iar restul `S − bază × N` se adaugă **primei rate**.
  - Exemplu: 1.000,00 / 3 = 333,34 + 333,33 + 333,33.
- **`fixed_installment`:** fiecare rată = `installment_amount_minor`. Costul dobânzii = `N × rată + avans − preț`. Dacă e negativ, se respinge la validare.
- **Editarea:**
  - fără rate confirmate: se regenerează tot;
  - cu rate confirmate: se regenerează doar cele neconfirmate și ne-sărite, care păstrează numerotarea. `installments_count` mai mic decât ultima rată confirmată se respinge.
  - La `zero_interest` cu rate confirmate, restul de împărțit = S − suma ratelor confirmate, împărțit pe ratele rămase după aceeași regulă.
- **Achitarea anticipată la data D:** toate ratele `planned` devin `skipped`. Se creează o cheltuială `confirmed` la D cu suma lor (editabilă), cu `installment_number = null` și `notes = "Achitare anticipată"`. Planul primește `paid_off_on = D` și nu mai generează nimic.
- **Datoria rămasă** = suma ratelor `planned`.
- **Ultima rată** = data ratei N (sau `paid_off_on`).

## §6 Ciclul financiar

- `cycle_mode = calendar`: ciclul e luna calendaristică.
- `cycle_mode = salary`: începutul teoretic al ciclului din luna L e ziua `salary_day` din L, ajustată la ultima zi a lunii dacă e cazul. Ciclul se termină în ziua dinaintea începutului următor.
- **Ajustarea după încasarea reală:** dacă există o tranzacție `confirmed` legată de regula `is_salary`, cu `occurred_on` la cel mult **5 zile** (înainte sau după) de un început teoretic, ciclul începe la **`occurred_on`-ul ei**. Ciclul precedent se termină în ziua dinainte.
- Fără regulă de salariu, se folosesc doar începuturile teoretice.
- Interfață: `CycleResolver::cycleFor(User, Date): Cycle{start, end}`, `::next(Cycle)`, `::previous(Cycle)`.

## §7 Inbox-ul „De confirmat”

Conține tranzacțiile `planned` care îndeplinesc una dintre condiții:
- **restant:** `occurred_on < azi`, indiferent de tip;
- **iminent și manual:** `occurred_on` între azi și azi + 3 zile, **și** nu se auto-confirmă (adică `auto_confirm = false` sau `is_variable_amount = true`).

Sortare: restanțele primele, apoi după dată. Acțiuni:
- **Confirmă:** cu sumă editabilă; data implicită e `occurred_on`, editabilă. FX se recalculează.
- **Sari peste:** `skipped`.
- **Mută data:** schimbă `occurred_on`.

## §8 Formula „Disponibil”

Pentru ciclul C = [start, end], toate sumele în RON (`amount_base_minor`), doar tranzacțiile din C:

| Simbol | Definiție |
|---|---|
| **I** | venituri `confirmed` |
| **E** | cheltuieli `confirmed` |
| **S** | economisit net: transferuri `confirmed` din conturi non-savings spre conturi `savings`, minus transferurile inverse |
| **P** | angajat rămas: cheltuieli `planned` + transferuri spre savings `planned` din C, inclusiv restanțele |
| **X** | venituri `planned` din C (așteptate, încă neîncasate) |
| **R** | report: dacă `include_carryover`, R = soldurile de deschidere ale conturilor non-savings (convertite în RON la cursul din `opening_date`), doar pentru conturile cu `opening_date < start`, + Σ(I − E − S) din toate tranzacțiile confirmate dinainte de `start`; altfel R = 0 |

- **Disponibil acum = R + I − E − S − P**
- **Disponibil dacă încasezi tot ce e planificat = Disponibil acum + X** (se afișează doar dacă X > 0)
- **Buget pe zi = floor(max(Disponibil acum, 0) / zile_rămase)**, unde `zile_rămase` = numărul de zile de la azi la `end`, inclusiv ambele capete. Pentru un ciclu trecut sau viitor, nu se afișează.

Reguli suplimentare:
- Transferurile între conturi non-savings (inclusiv rambursarea cardului de credit) sunt **neutre**.
- Cheltuiala plătită cu cardul de credit contează la data cheltuielii.
- `skipped` nu intră nicăieri.
- Tranzacțiile cu `fx_status = pending` și `amount_base_minor = null` se exclud, iar răspunsul conține `has_pending_fx = true` (UI-ul arată o notă).

## §9 Scenariu canonic (test obligatoriu, identic cu datele din mockup)

**Setări:** `salary_day = 10`, `cycle_mode = salary`, `include_carryover = true`, azi = **2027-01-14**. Regula de salariu e lunară pe 10, iar salariul de ianuarie a fost confirmat pe **2027-01-08** (vineri).

**Ciclul așteptat:** 2027-01-08 – 2027-02-09. `zile_rămase = 27`.

**Tranzacțiile din ciclu:**

| Categorie | Tranzacții | Total |
|---|---|---|
| I (confirmat) | 6.500,00 (salariu, 08.01) + 350,00 (freelance, 12.01) | **6.850,00** |
| E (confirmat) | 230,45 (09.01) + 1.800,00 (10.01) + 250,00 (11.01) + 49,99 (12.01) + 145,00 (12.01) + 87,20 (13.01) | **2.562,64** |
| S | 500,00 (08.01, Card salariu → Economii) | **500,00** |
| P (planificat) | 200,00 (15.01, Altex 2/10) + 300,00 (20.01, utilități, variabil) + 65,00 (25.01) + 340,00 (28.01, IKEA 4/12) + 150,00 (01.02) | **1.055,00** |
| X (planificat) | 1.200,00 (15.01, freelance, `auto_confirm = false`) | **1.200,00** |
| R (fixture) | vezi construcția de mai jos | **420,00** |

**Construcția lui R.** Toate conturile au `opening_date` = 2026-10-01. Cursul fixture EUR e 4,9750 pentru 2026-10-01 și pentru 2027-01-06.
- Card salariu (RON, curent): sold de deschidere 1.640,00.
- Revolut EUR (curent): sold de deschidere 49,99 €, adică 248,70 lei.
- Economii (savings): sold de deschidere 8.000,00, exclus din R.
- Tranzacțiile confirmate dinainte de 08.01:
  - IKEA ratele 1–3: 3 × 340,00 = 1.020,00;
  - Altex rata 1: 200,00;
  - Booking 49,99 € pe 06.01 = 248,70 lei.
- R = 1.640,00 + 248,70 − 1.020,00 − 200,00 − 248,70 = **420,00**.

**Rezultate așteptate:**
- **Disponibil acum = 3.152,36**
- **Disponibil dacă încasezi tot = 4.352,36**
- **Buget pe zi = 116,75**

**Inbox-ul așteptat**, în această ordine:
1. „Utilități decembrie” (planned, 2027-01-05, restant, variabil, 300,00);
2. „Freelance — factura 0012” (2027-01-15).

Rata Altex de pe 15.01 **nu** apare în inbox (se auto-confirmă).

**Rate:**
- Altex: `zero_interest`, preț 2.000,00, N = 10, prima rată 2026-12-15. Rata 1 confirmată, rămas 1.800,00, ultima rată 2027-09-15.
- IKEA: `fixed_installment`, preț 3.900,00, 12 × 340,00, prima rată 2026-10-28. Ratele 1–3 confirmate, rămas 3.060,00, cost dobândă 180,00, ultima rată 2027-09-28.
- **Datorie totală = 4.860,00.**

**Prognoza pe ciclul următor (2027-02-10 – 2027-03-09):**
- venit așteptat 6.500,00;
- angajat 3.404,99 (1.800 + 49,99 + 200 + 340 + 300 + 65 + 150 + 500 economii lunare);
- liber **3.095,01**.
- **Simulator** (3.000,00 în 12 rate, `zero_interest`, fără avans): 250,00 pe lună, iar liberul devine **2.845,01**.

**FX:** tranzacția de 49,99 EUR din 2027-01-06, cu cursul fixture 4,9750, are `amount_base_minor = 24870` (248,70 lei).

> Notă pentru fixture: utilitățile din decembrie (restanța) au `occurred_on` 2027-01-05, deci aparțin ciclului anterior și nu intră în P-ul ciclului curent.
