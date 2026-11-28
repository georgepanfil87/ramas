# M5 — Import CSV și scanare de bonuri

| | |
|---|---|
| **Efort** | ~15 h |
| **Interval** | 1 – 12 feb 2027 |
| **Deadline** | **vineri, 12 februarie 2027** |
| **Depinde de** | M4 |
| **Citește înainte** | `docs/domeniu.md` §3 (`import_*`, `categorization_rules`, `receipt_scan_logs`), §2, §7; `CLAUDE.md` §6 |
| **Ecrane** | Im1, Im2, Im3, Im4, S5, B1, B2, B3, B4, T2 (butonul „Scanează bon”) |

**Obiectiv:** mai puțină introducere manuală. Imporți extrasul băncii și fotografiezi bonurile, iar utilizatorul doar confirmă.

---

### Pasul 1 — Parserul CSV

**Implementezi:** `app/Domain/Import/CsvParser`, cu:
- detectarea encoding-ului (UTF-8 cu sau fără BOM, Windows-1250, ISO-8859-2) și conversia în UTF-8;
- detectarea delimitatorului (`,` `;` tab);
- separator zecimal configurabil (virgulă sau punct, cu sau fără separator de mii);
- formate de dată configurabile (`d.m.Y`, `d/m/Y`, `Y-m-d`, `d-m-Y`);
- suma cu semn sau coloane separate debit/credit;
- sărirea primelor K rânduri;
- limitele `CSV_MAX_KB` și `CSV_MAX_ROWS`.

**Criterii de acceptare:**
- teste cu fixture-uri **sintetice**, cu diacritice în Windows-1250, BOM, `;` și virgulă zecimală, debit/credit separat, metadate pe primele 5 rânduri, fișier prea mare;
- **fără date bancare reale în repo**.

### Pasul 2 — Fluxul de import în API

**Implementezi:**
- `POST /imports` (upload, cu cont): parsează în memorie și creează `import_batch` în starea `preview` cu `parsed_rows`; **fișierul nu se stochează**;
- `GET /imports/{id}/preview`: primele 20 de rânduri brute;
- `PUT /imports/{id}/mapping`, cu salvare opțională ca `import_preset`;
- `GET /imports/{id}/dry-run`: pentru fiecare rând, `new`, `duplicate` sau `matched` (cu ID-ul tranzacției planificate);
- `POST /imports/{id}/commit`, cu selecția rândurilor; șterge `parsed_rows`;
- `POST /imports/{id}/revert`: șterge tranzacțiile batch-ului și redă statusul `planned` elementelor confirmate prin potrivire.

**Criterii de acceptare:**
- un import repetat al aceluiași fișier dă 100% `duplicate`;
- revert-ul readuce exact starea dinainte (test);
- teste de izolare.

### Pasul 3 — Potrivire și categorizare

**Implementezi:**
- `import_hash` = sha256(cont + dată + sumă + descriere normalizată: lowercase, fără diacritice, spații comprimate);
- potrivirea cu elementele `planned`: același cont, suma la ±max(1%, 1,00 leu), data la ±3 zile. Dacă sunt mai multe candidate, se alege cea mai apropiată ca dată. Commit-ul confirmă elementul planificat (suma și data din extras) în loc să creeze unul nou;
- `categorization_rules` (CRUD + ecranul **S5**), aplicate în ordinea priorității;
- sugestia „Creează regulă” după ce utilizatorul alege aceeași categorie de ≥ 3 ori pentru același comerciant.

**Criterii de acceptare:**
- Netflix 49,99 din extras se potrivește cu Netflix-ul planificat;
- o diferență de 4 zile nu se potrivește;
- regula „contains KAUFLAND” prinde și „Kaufland Romania SCS”.

### Pasul 4 — UI-ul wizard-ului de import

**Implementezi:** ecranele **Im1–Im4**, conform mockup-ului, pe pași, cu progres și înapoi.

**Criterii de acceptare:**
- wizard-ul funcționează pe mobil (tabelul din Im3 are scroll orizontal sau carduri) și pe desktop;
- presetul salvat se aplică automat la următorul import pe același cont.

### Pasul 5 — Scanarea bonurilor (backend)

**Implementezi:**
- interfața `ReceiptExtractor`, cu `extract(binary image): ReceiptData`;
- driver pentru furnizorul AI din `RECEIPT_AI_PROVIDER`; modelul din `RECEIPT_AI_MODEL` (nu hardcodezi numele modelului);
- driver fake pentru teste;
- promptul cere **JSON strict**: `merchant`, `date` (YYYY-MM-DD), `total` (string zecimal), `currency`, `suggested_category` (din lista categoriilor utilizatorului), `confidence` per câmp (0–1). Răspunsul se validează, iar unul invalid e tratat ca eroare;
- `POST /api/v1/receipts/scan`: imagine max. 5 MB, procesată în memorie, fișierul temporar șters în `finally`; rate limit `RECEIPT_SCANS_PER_DAY` per utilizator (din `receipt_scan_logs`); timeout `RECEIPT_AI_TIMEOUT_SECONDS`;
- endpoint-ul **nu creează tranzacții**: întoarce doar datele extrase.

**Criterii de acceptare:**
- teste cu driverul fake: succes, JSON invalid, timeout, limită atinsă;
- test care verifică faptul că nu rămâne niciun fișier în directorul temporar după request;
- conținutul bonului nu apare în loguri.

### Pasul 6 — Scanarea bonurilor (frontend)

**Implementezi:**
- butonul „Scanează bon” din T2 și ecranele **B1–B4**;
- `<input type="file" accept="image/*" capture="environment">`;
- redimensionare în browser la max. 1600 px, JPEG ~0.8, re-encodare prin canvas (elimină EXIF/GPS);
- B3 precompletează formularul de cheltuială, cu câmpurile sub 0,7 încredere evidențiate. Salvarea folosește endpoint-ul normal de tranzacții, cu `source = receipt`.

**Criterii de acceptare:**
- nimic nu se salvează fără apăsarea „Salvează cheltuiala”;
- imaginea trimisă la server are max. 1600 px și nu conține EXIF (test Vitest pe utilitarul de compresie).

---

## Demo M5

1. Imporți un CSV exportat din banca ta. Mapezi coloanele o dată și salvezi presetul. Duplicatele sunt sărite, iar plata Netflix e potrivită cu cea planificată.
2. Anulezi importul și verifici că totul a revenit la starea dinainte, apoi îl refaci.
3. Fotografiezi un bon de la supermarket: formularul vine completat cu comerciantul, data, suma și categoria, iar tu doar confirmi.
