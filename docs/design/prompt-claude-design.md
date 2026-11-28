# Prompt pentru Claude Design — mockup „Rămas”

> Copiază tot ce e sub linie în Claude Design.

---

Vreau mockup-ul complet pentru **„Rămas”**, o aplicație web (PWA) de urmărire a veniturilor și cheltuielilor, pentru utilizatori din România. Interfața e în **română, cu diacritice**. Lucrează ecran cu ecran, după lista de mai jos, și folosește **exact datele de exemplu** din secțiunea „Date de exemplu”, ca toate ecranele să spună aceeași poveste și cifrele să fie coerente între ele.

## 1. Ce face aplicația (context)

Ideea centrală: **imediat după ce îmi intră salariul, să știu câți bani îmi rămân cu adevărat**, după chirie, rate, abonamente, utilități și economii.

- **Ciclul financiar** nu e luna calendaristică, ci intervalul de la un salariu la următorul. Dacă salariul vine mai devreme (ex. vineri, pentru că ziua de salariu pică duminică), ciclul începe la data reală a încasării.
- **Cheltuielile recurente** (chirie, abonamente, utilități) se generează automat ca „planificate”. Abonamentele se confirmă singure. Cele cu sumă variabilă (utilitățile) așteaptă confirmarea, cu suma reală.
- **Cumpărăturile în rate** nu apar ca o cheltuială cu prețul întreg: fiecare rată apare la scadența ei. Utilizatorul vede datoria rămasă și când se termină fiecare plan.
- **Multi-monedă:** fiecare tranzacție e în moneda ei și are echivalentul în lei la cursul BNR.
- **Import din extras bancar (CSV)** și **scanarea bonurilor** cu AI. Datele extrase de AI se confirmă mereu manual.
- Conturi publice, deci autentificare, onboarding, export și ștergerea datelor (GDPR).

## 2. Direcția vizuală

- **Mobile-first.** Cadrul principal e **390 × 844** (telefon). Câteva ecrane au și variantă **desktop 1440 × 900** (marcate cu 🖥).
- Ton: **calm, de încredere, prietenos**. Să nu semene cu o bancă corporatistă și nici cu o aplicație de trading. Banii sunt un subiect stresant pentru mulți; interfața trebuie să liniștească, nu să alarmeze.
- **Cifrele sunt eroul.** Folosește cifre tabulare (aliniate), ierarhie clară între cifra principală și restul. Format românesc: `1.234,56 lei`, date ca `14 ian.` sau `14.01.2027`.
- Paletă: neutru cald pentru fundal, **un singur accent** pentru acțiuni și culori semantice accesibile (contrast AA):
  - venit = verde;
  - cheltuială = ton neutru-închis, **nu roșu**, pentru că cheltuielile sunt normale, nu erori;
  - roșul e doar pentru depășiri (disponibil negativ) și acțiuni distructive;
  - planificat / estimat = stil distinct (ex. contur punctat sau text secundar), ca să se deosebească vizual de confirmat.
- Iconițe simple, liniare, pentru categorii. **Fără logo-uri de magazine sau bănci**: comercianții apar doar ca text.
- Componente compatibile cu **Tailwind + shadcn/ui** (carduri, sheet-uri de jos, tabs, badge-uri, toggle-uri). Colțuri ușor rotunjite, spațiere generoasă.
- Navigare pe mobil: **bară jos cu 5 intrări**: Acasă · Tranzacții · **＋ (adaugă, central, evidențiat)** · De confirmat (cu badge) · Mai mult. Pe desktop: sidebar stânga.
- Suport pentru **mod întunecat**, arătat pe D1 și T1.

## 3. Date de exemplu (folosește-le exact)

Utilizator: **Andrei Popescu**, `andrei@exemplu.ro`. Ziua de salariu: **10**. Azi: **joi, 14 ianuarie 2027**.

**Ciclul curent: 8 ian – 9 feb 2027.** Ziua 10 pică duminică, salariul a venit vineri pe 8, deci ciclul a început pe 8. E ziua **7 din 33** și mai sunt **27 de zile**, inclusiv azi.

**Conturi** (soldurile sunt ilustrative și nu intră în calculul dashboard-ului de mai jos):
| Cont | Tip | Monedă | Sold |
|---|---|---|---|
| Card salariu | curent | RON | 3.102,36 lei |
| Numerar | cash | RON | 180,00 lei |
| Revolut EUR | curent | EUR | 212,40 € (≈ 1.056,69 lei) |
| Economii | economii | RON | 8.500,00 lei |

**Venituri confirmate în ciclu (I = 6.850,00 lei):**
- 8 ian · Salariu · 6.500,00 lei
- 12 ian · Freelance · Proiect logo · 350,00 lei

**Cheltuieli confirmate în ciclu (E = 2.562,64 lei):**
- 9 ian · Alimente · Kaufland · 230,45 lei
- 10 ian · Locuință · Chirie · 1.800,00 lei *(recurentă)*
- 11 ian · Transport și combustibil · Benzinărie · 250,00 lei
- 12 ian · Abonamente · Netflix · 49,99 lei *(recurentă, auto-confirmată)*
- 12 ian · Restaurante și livrări · Restaurant · 145,00 lei
- 13 ian · Alimente · Lidl · 87,20 lei

**Economisit în ciclu (S = 500,00 lei):** 8 ian · transfer Card salariu → Economii · 500,00 lei

**Planificat, rămas de plătit în ciclu (P = 1.055,00 lei):**
- 15 ian · Rată Altex — Laptop · rata 2/10 · 200,00 lei
- 20 ian · Utilități · estimat 300,00 lei *(sumă variabilă, de confirmat)*
- 25 ian · Telefon și internet · 65,00 lei
- 28 ian · Rată IKEA — Canapea · rata 4/12 · 340,00 lei
- 1 feb · Abonament sală · 150,00 lei

**Venit planificat, încă neîncasat (X = 1.200,00 lei):** 15 ian · Freelance — factura 0012 · 1.200,00 lei *(de confirmat la încasare)*

**Report din ciclul anterior (R):** 420,00 lei

**Cifrele dashboard-ului:**
- **Disponibil acum: 3.152,36 lei** (= 420,00 + 6.850,00 − 2.562,64 − 500,00 − 1.055,00)
- **Buget pe zi: 116,75 lei** (3.152,36 / 27 zile)
- **Dacă încasezi tot ce e planificat: 4.352,36 lei** (= 3.152,36 + 1.200,00), afișat ca linie secundară

**Datorii (rate):**
| Plan | Detalii | Progres | Rămas | Ultima rată |
|---|---|---|---|---|
| Altex — Laptop | 2.000,00 lei, 10 rate fără dobândă | 1/10 plătite | 1.800,00 lei | 15 sep 2027 |
| IKEA — Canapea | 12 × 340,00 lei, rată fixă; preț 3.900,00 lei, cost dobândă 180,00 lei | 3/12 plătite | 3.060,00 lei | 28 sep 2027 |
| **Total datorie** | | | **4.860,00 lei** | |

**Tranzacție în valută (pentru T3):** 6 ian · Revolut EUR · Călătorii · Booking · **49,99 €** · curs BNR 4,9750 · **≈ 248,70 lei**. Aparține ciclului anterior.

**Prognoza pe următorul ciclu (10 feb – 9 mar):**
- venit așteptat: 6.500,00 lei;
- angajat: 3.404,99 lei (chirie 1.800, Netflix 49,99, Altex 200, IKEA 340, utilități estimate 300, internet 65, sală 150, economii 500);
- liber: **3.095,01 lei**.

**Simulator „Îmi permit?”:** telefon de 3.000,00 lei în 12 rate fără dobândă = 250,00 lei/lună. Liberul pe ciclul următor scade la **2.845,01 lei** și rămâne afectat 12 cicluri.

**Inbox „De confirmat” (badge 2)** conține elementele cu scadența cel mult azi + 3 zile, plus restanțele:
- **Freelance — factura 0012**, venit așteptat 1.200,00 lei, 15 ian (mâine)
- **Utilități decembrie**, estimat 300,00 lei, scadență 5 ian, **restant**. Utilizatorul îl confirmă cu suma reală de 312,40 lei.

> Notă: utilitățile din decembrie sunt în ciclul anterior și nu schimbă cifrele de mai sus.

## 4. Ecranele (fiecare ca frame separat, cu ID-ul în titlu)

Pentru fiecare ecran arată starea normală, iar acolo unde e indicat, și stările **gol / încărcare / eroare**.

### A — Autentificare
- **A1 Bun venit / Autentificare.** Logo: wordmark „Rămas” (cu diacritice), cu un semn grafic simplu care sugerează „ce rămâne”, de ex. un cerc parțial umplut; fără monede sau pușculițe clișeu, propunerea de valoare într-o frază („Știi exact cât îți rămâne după salariu”), email, parolă, „Ai uitat parola?”, link spre cont nou.
- **A2 Cont nou.** Nume, email, parolă (cu indicator de putere și cerința de minim 10 caractere), acord termeni și confidențialitate (link-uri).
- **A3 Verifică-ți emailul.** Ilustrație simplă, adresa la care s-a trimis, „Retrimite emailul” (cu countdown), „Am greșit adresa”.
- **A4 Resetare parolă.** Două stări: cererea (email) și setarea parolei noi.

### O — Onboarding (prima autentificare, 3 pași, cu progres sus)
- **O1 Ciclul tău.** „În ce zi îți intră salariul?” (selector 1–31, „Ultima zi a lunii”), opțiune „Folosește luna calendaristică”, explicație scurtă despre ciclu.
- **O2 Conturile tale.** Adaugi conturi: nume, tip, monedă, sold actual. Sugestii rapide: Card salariu, Numerar, Economii.
- **O3 Cheltuieli fixe.** Checklist cu sugestii (Chirie, Utilități, Internet și telefon, Abonamente, Sală) și câmp de sumă la fiecare, plus salariul ca venit recurent. Butoane „Termină” și „Sari peste”.

### D — Acasă
- **D1 Dashboard** 🖥 *(și mod întunecat)*.
  - Sus: „Ciclul 8 ian – 9 feb”, bara de progres „ziua 7 din 33”.
  - Cifra mare **Disponibil acum 3.152,36 lei** și sub ea „Buget pe zi: 116,75 lei · 27 zile rămase”, apoi linia secundară „Dacă încasezi și factura de 1.200,00 lei: 4.352,36 lei”.
  - Card de defalcare: Report +420,00 · Încasat +6.850,00 · Cheltuit −2.562,64 · Economisit −500,00 · Angajat rămas −1.055,00.
  - Card „Urmează în ciclu” (lista P, cu date și badge „rată 2/10”, „estimat”).
  - Card „De confirmat (2)”, mini-card „Datorii 4.860,00 lei”, scurtătură „Îmi permit?”.
  - Stare goală (utilizator nou, fără salariu înregistrat): îndemn „Înregistrează-ți salariul ca să vezi cât îți rămâne”.
  - Variantă **disponibil negativ** (−240,00 lei), cu ton de avertizare, dar nu alarmant.
- **D2 Cum se calculează?** Bottom sheet deschis din cardul de defalcare: formula pe rânduri, în limbaj simplu, cu cifrele de mai sus.
- **D3 Istoric cicluri.** Listă de cicluri anterioare cu încasat / cheltuit / economisit / rămas la final. Tap pe un ciclu deschide dashboard-ul lui, în mod read-only.

### T — Tranzacții
- **T1 Listă tranzacții** 🖥 *(și mod întunecat)*.
  - Căutare, chip-uri de filtre (Perioadă, Cont, Categorie, Tip).
  - Listă grupată pe zile, cu total pe zi. Rândul are iconița categoriei, comerciantul sau descrierea, contul, suma; venitul în verde cu „+”.
  - Rândurile planificate au stil distinct. Badge-uri pentru „rată 2/10”, „din bon”, „import”, „€”.
  - Pe desktop: tabel cu coloane sortabile.
  - Stări: goală și încărcare (skeleton).
- **T2 Adaugă (bottom sheet de pe ＋).**
  - Tabs: Cheltuială / Venit / Transfer.
  - Suma mare primul câmp (tastatură numerică), moneda lângă.
  - Grid de categorii cu iconițe, cont (implicit ultimul folosit), dată (implicit Azi), comerciant sau descriere, notă.
  - Buton secundar **„Scanează bon”**.
  - Toggle **„Plătit în rate”**. Arată și starea cu toggle activ: număr de rate, data primei rate, mod (Fără dobândă / Rată fixă), avans. Previzualizare: „10 rate × 200,00 lei, ultima pe 15 sep 2027”.
- **T3 Detaliu tranzacție.** Tranzacția Booking în EUR: 49,99 €, linia „≈ 248,70 lei · curs BNR 4,9750 din 6 ian 2027”, cont, categorie, sursă. Acțiuni: Editează, Șterge (cu dialog de confirmare).
- **T4 Transfer.** Din cont → în cont, sumă. La monede diferite apare și suma primită. Exemplu: Card salariu → Economii, 500,00 lei.

### C — De confirmat
- **C1 Inbox.** Elementele cu acțiunile Confirmă / Sari peste / Mută data. Restanțele sunt marcate „restant de 9 zile”. Stare goală: „Totul e la zi ✓”.
- **C2 Confirmare cu sumă variabilă.** Sheet pentru „Utilități decembrie”: estimat 300,00 lei, câmp pentru suma reală completat cu 312,40 lei, diferența „+12,40 lei față de estimare”.

### R — Recurențe
- **R1 Plăți și venituri recurente.** Grupate: Venituri (Salariu, pe 10, lunar) și Cheltuieli (Chirie, Netflix, Utilități „variabil”, Internet, Sală, Economii lunare). Fiecare are suma, frecvența, următoarea dată și badge „auto” sau „de confirmat”.
- **R2 Formular regulă.** Nume, tip, sumă și „Suma variază de la o lună la alta”, cont, categorie, frecvență (săptămânal / lunar / anual, la fiecare N), zi, data de început, data de sfârșit (opțional), „Confirmă automat”, „Acesta e salariul meu” (doar la venit). Notă: „Modificările se aplică doar plăților viitoare.”

### I — Rate și datorii
- **I1 Datorii.** Totalul de 4.860,00 lei, lista planurilor cu bară de progres, rata lunară, ultima rată. Grafic mic „Cât se eliberează în fiecare lună” până în sep 2027.
- **I2 Detaliu plan.** IKEA — Canapea:
  - rezumat: preț 3.900,00, 12 × 340,00, cost dobândă 180,00, plătit 3/12, rămas 3.060,00;
  - lista scadențelor cu stările plătit / urmează / viitor.
  - Acțiunile: Editează, Achită anticipat.
- **I3 Achitare anticipată.** Sheet: data, suma propusă de 3.060,00 lei (editabilă, „banca îți poate cere altă sumă”) și efectul: „9 rate vor fi închise”.

### P — Prognoză
- **P1 Prognoză 3 cicluri.** Pentru fiecare ciclu: venit așteptat, angajat (cu defalcare: recurente, rate, economii) și liber. Primul ciclu cu cifrele de mai sus; următoarele două cu cifre apropiate.
- **P2 Îmi permit?** Simulator: preț, număr de rate (slider 1–36), avans. Rezultat: rata lunară 250,00 lei, graficul liber-înainte vs liber-după pe următoarele cicluri, mesaj clar („Îți rămân 2.845,01 lei liberi pe ciclul următor”). Buton „Salvează ca plan de rate” și mențiunea „Nimic nu se salvează până nu apeși”.

### Rp — Rapoarte 🖥
- **Rp1 Rapoarte ciclu.** Grafic cheltuieli pe categorii (bare orizontale sau donut), comparație cu ciclul anterior (± pe categorie), top comercianți, cât din cheltuieli e „în rate”. Selector de ciclu.

### Im — Import extras bancar (wizard în 4 pași) 🖥
- **Im1 Încarcă fișierul.** Drop zone sau alegere fișier, alegerea contului, preset salvat („Formatul băncii mele”). Limite: 2 MB, 5.000 de rânduri.
- **Im2 Mapează coloanele.** Preview cu primele rânduri. Pe fiecare coloană un dropdown: Dată / Sumă / Debit / Credit / Descriere / Ignoră. Format dată, separator zecimal, „Sari primele N rânduri”, „Salvează ca preset”.
- **Im3 Verifică.** Tabel cu status pe rând: **Nou** (cu categorie sugerată), **Duplicat** (debifat implicit), **Potrivit cu o plată planificată** (ex. Netflix 49,99 → „confirmă plata planificată”). Sumar sus: 42 noi · 3 duplicate · 4 potriviri.
- **Im4 Gata.** Rezultatul, butonul „Anulează importul”, sugestie de reguli („Ai pus 5 tranzacții KAUFLAND la Alimente. Creezi o regulă?”).

### B — Scanare bon
- **B1 Fotografiază bonul.** Vizor de cameră cu ghidaj de încadrare, sfat („Bonul întins, lumină bună”), alternativa „Alege din galerie”. Mesaj discret: „Poza nu este păstrată.”
- **B2 Se citește bonul…** Stare de încărcare (până la ~10–20 s), cu „Anulează”.
- **B3 Verifică datele.** Formularul de cheltuială precompletat: Kaufland, 13 ian 2027, 187,32 lei, Alimente. Câmpul cu încredere mică (data) e evidențiat cu „Verifică”. Butoane: „Salvează cheltuiala” și „Reîncearcă”.
- **B4 Erori.** „Nu am putut citi bonul” (cu sfaturi) și „Ai atins limita de 20 de scanări pe azi”.

### S — Mai mult și setări
- **S1 Meniul Mai mult.** Recurențe, Datorii, Prognoză, Rapoarte, Import, Conturi, Categorii, Reguli de categorizare, Setări, Date și confidențialitate, Deconectare.
- **S2 Setări.** Ziua salariului, tip ciclu, „Include ce a rămas din ciclul anterior” (cu explicație), fus orar, profil, schimbare parolă, temă.
- **S3 Conturi.** Listă cu soldul în moneda contului și echivalentul în lei. Formular cont. Arhivare.
- **S4 Categorii.** Venituri / Cheltuieli, iconiță și culoare, arhivare.
- **S5 Reguli de categorizare.** „Dacă descrierea conține KAUFLAND → Alimente”, cu prioritate.
- **S6 Date și confidențialitate.** Export date (JSON/CSV), ștergere cont (zonă de pericol, cu reintroducerea parolei și confirmare explicită), link-uri spre politica de confidențialitate și termeni, mențiunea „Datele tale sunt găzduite în UE”.

### X — Stări globale
- **X1 Offline.** „Ești offline. Datele se vor încărca când revii.”
- **X2 Eroare generală.** Cu „Reîncearcă”.
- **X3 Toast-uri.** „Cheltuială salvată” (cu „Anulează”), „Import anulat”.
- **X4 Dialog de confirmare distructivă.**

## 5. Ce vreau să primesc

1. **Un mini design system** înainte de ecrane: culori (cu nume semantice: `background`, `foreground`, `primary`, `income`, `expense`, `planned`, `warning`, `danger`, `muted`), tipografie (inclusiv stilul pentru cifra mare), spațiere, raze și componentele de bază (buton, input sumă, rând tranzacție, card, badge, bottom sheet, bară de navigare). Ca valori ușor de transpus în Tailwind / variabile CSS shadcn.
2. **Toate ecranele de mai sus**, fiecare ca frame separat, cu **ID-ul în nume** (ex. „D1 Dashboard”), pe 390 × 844, plus variantele 🖥 pe 1440 × 900 și cele în mod întunecat cerute.
3. **Un flow** (ecrane legate) pentru: onboarding → dashboard; adăugare cheltuială în rate (T2 → I2); scanare bon (B1 → B3 → T1); import (Im1 → Im4).

## 6. De evitat

- Logo-uri sau culori de brand ale băncilor și magazinelor.
- Roșu pentru cheltuielile normale.
- Cifre cu format englezesc (1,234.56).
- Grafice decorative fără sens: fiecare grafic răspunde la o întrebare.
- Texte de umplutură „Lorem ipsum”: folosește datele de mai sus.
- Ecrane aglomerate: pe mobil, o întrebare principală pe ecran.
