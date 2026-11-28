---
name: api-endpoint
description: Convențiile Rămas pentru endpoint-uri Laravel /api/v1 - controller subțire, Form Request, API Resource, scoping pe utilizator, erori JSON, no-store și testele obligatorii (feature + izolare). Folosește-l când adaugi sau modifici o rută API.
---

Convențiile vin din `CLAUDE.md` §4 și `docs/arhitectura.md`. Pentru fiecare endpoint nou sau modificat:

## Structură
| Strat | Unde | Regulă |
|---|---|---|
| Rută | `routes/api.php`, grupul `v1` | prefix `/api/v1`, middleware `auth:sanctum` + `verified` |
| Validare | `app/Http/Requests/…Request.php` | toate regulile aici; sumele intră ca întregi `*_minor` |
| Controller | `app/Http/Controllers/Api/V1/…` | subțire: validează → cheamă serviciul din `app/Domain/…` → întoarce Resource |
| Logică | `app/Domain/{Money,Fx,Recurrence,Installments,Cycle,Import,Receipts}` | pură, testabilă fără HTTP |
| Output | `app/Http/Resources/…Resource.php` | fără câmpuri interne, fără `user_id` |

## Izolarea între utilizatori
- Orice resursă se încarcă **prin utilizator**: `$request->user()->accounts()->findOrFail($id)`. Niciodată `Account::find($id)`.
- Resursa altui utilizator întoarce **404**, nu 403 (nu confirmăm că există).
- Route model binding doar cu scoping explicit (`scopeBindings()` sau rezolvare în controller).

## Răspunsuri
- Erori uniforme `{ "message": "...", "errors": { "câmp": ["..."] } }`; mesajele de validare în română.
- Antetul `Cache-Control: no-store` pe toate răspunsurile cu date financiare (middleware pe grupul `v1`, nu per controller).
- Paginare: cursor sau standard, după ce spune modulul.

## Teste obligatorii (Pest)
Pentru fiecare endpoint, în `tests/Feature/Api/V1/`:
1. cazul fericit, cu forma exactă a JSON-ului;
2. validare: câte un caz pentru fiecare regulă importantă;
3. neautentificat → 401; neverificat → 403;
4. **izolare**: utilizatorul B primește 404 pe GET/PATCH/DELETE pe resursa lui A și nu o vede în listă;
5. dacă endpoint-ul nu are voie să scrie (ex. `forecast/simulate`): numărul de rânduri rămâne neschimbat.

Șablon pentru testul de izolare: [sabloane/isolation-test.php](sabloane/isolation-test.php).

Nu adăuga librării (ex. pentru policies, DTO-uri sau query builders) fără aprobare (`docs/arhitectura.md` §3).
