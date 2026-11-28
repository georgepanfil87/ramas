# Design tokens

> Valori extrase din planșa „Design system” a mockup-ului (`docs/design/mockup.md`), 28 nov 2026.
> Claude Code le mapează în variabilele CSS shadcn și în `tailwind`.
> Unde mockup-ul nu dă o valoare (marcat **nedefinit**), Claude Code propune una în raportul pasului și așteaptă aprobarea.
> Valorile dark marcate *(M1/1)* și *(M1/5)* au fost propuse de Claude Code și aprobate de utilizator la pașii respectivi.

## Culori (light / dark)

| Token | Light | Dark | Folosire |
|---|---|---|---|
| `background` | `#F7F5F0` | `#141311` | fundal |
| `foreground` | `#1F1D1A` | `#ECE8E0` | text principal |
| `muted` | `#EFEBE3` | `#2A2723` *(M1/1)* | fundaluri discrete, butoane secundare, iconițe |
| `muted-foreground` | `#6B665D` | `#A39D92` *(M1/1)* | text secundar |
| `card` | `#FFFFFF` | `#1E1C19` | carduri |
| `border` | `#ECE7DC` | `#2C2925` | borduri carduri |
| `input` | `#DDD7CB` | `#3A3631` *(M1/1)* | bordura câmpurilor |
| `primary` | `#2F5D8A` | `#8FB4DB` | accent, acțiuni, focus |
| `primary-foreground` | `#FFFFFF` | `#141311` *(M1/1)* | text pe primary |
| `income` | `#1E7A4C` | `#5CC28C` | venituri (fundal iconiță `#E3F1E9`) |
| `expense` | `#2B2925` | `#D9D4CA` | cheltuieli — neutru, **nu roșu** |
| `planned` | `#6B665D` + contur punctat `#C9C2B4` | `#A39D92` + contur `#4A453E` *(M1/1)* | elemente planificate și estimate |
| `warning` | `#9A5B00` | `#F0B357` | atenționări, restanțe (badge: fundal `#FFF1DB`, text `#7A4800`) |
| `danger` | `#B42318` | `#F07A6E` | disponibil negativ, acțiuni distructive |

Alte valori folosite în mockup, cu numele lor în cod (`resources/css/app.css`):

| Token | Light | Dark | Folosire |
|---|---|---|---|
| `primary-hover` | `#234868` | `#A9C6E5` *(M1/5)* | link și buton primary la hover |
| `income-subtle` | `#E3F1E9` | `#1B3226` *(M1/5)* | fundal iconiță venit, mesaje de succes |
| `warning-subtle` / `warning-subtle-foreground` | `#FFF1DB` / `#7A4800` | `#3A2B12` / `#F0B357` *(M1/5)* | badge și mesaje de atenționare |
| `badge-neutral` / `badge-neutral-foreground` | `#EEEAE2` / `#4A463F` | `#2E2B26` / `#D9D4CA` *(M1/5)* | badge neutru |
| `badge-auto` / `badge-auto-foreground` | `#E6EEF6` / `#2F5D8A` | `#1E2C3B` / `#8FB4DB` *(M1/5)* | badge „auto”, avatar, mesaje informative |
| `outline-border` | `#C9D6E4` | `#3F5468` *(M1/5)* | bordura butonului outline (decorativă) |

Contrast text/fundal pentru valorile dark de mai sus: între 6,2:1 și 10,5:1 (AA). `outline-border` e decorativă (2,2:1 pe `card`, ca și varianta light), textul butonului are contrast separat.

Reguli: cheltuielile sunt neutre; roșul apare doar la depășiri și acțiuni distructive. Toate perechile text/fundal trebuie să treacă de AA (4,5:1).

## Tipografie

Font: **Inter** (400, 500, 600, 700), fallback `system-ui, sans-serif`. Toate sumele: `font-variant-numeric: tabular-nums`.

| Rol | Mărime / line-height | Greutate | Altele | Token (`text-*`) |
|---|---|---|---|---|
| Cifra principală (D1) | 44 / 44 | 700 | letter-spacing −3%; „lei” la 50% (22 px, 600, `muted-foreground`) | `text-display` |
| Titlu ecran | 24 / 30 | 600 | letter-spacing −1% | `text-title` |
| Titlu card | 17 / 24 | 600 | | `text-card-title` |
| Corp | 16 / 24 | 400 | | `text-body` |
| Sumă în rând | 15 | 600 | tabular-nums | `text-row` |
| Secundar | 13 / 18 | 400 | `muted-foreground` | `text-secondary` |
| Etichetă | 11 | 600 | majuscule, letter-spacing 6% | `text-label` |
| Input sumă | 36 | 700 | tabular-nums | `text-amount-input` |

Token-urile `text-*` se definesc în `@theme` (`--text-title: 24px; --text-title--line-height: 30px;` etc.), ca ecranele să nu folosească mărimi arbitrare (`text-[15px]`).

## Spațiere, raze, umbre

- **Scala de spațiere** (px): 4 · 8 · 12 · 16 · 24 · 32 · 48 (Tailwind 1, 2, 3, 4, 6, 8, 12).
- **Ecran mobil:** padding lateral 20, spațiu între carduri 12, ținte de atingere ≥ 44 px.
- **Raze:** `sm` 8 (badge-uri), `md` 12 (butoane, inputuri; `--radius: 12px`), `lg` 16 (carduri), `xl` 24 (bottom sheet, doar colțurile de sus). Badge-urile pill: 999.
- **Umbre:** bottom sheet `0 -8px 24px rgba(31,29,26,.08)`; cadrul de telefon `0 12px 32px rgba(31,29,26,.08)`. Cardurile nu au umbră, doar bordură.

## Componente de referință

- **Butoane:** înălțime 48, padding orizontal 20, rază 12, text 15/600. Variante: primary, secundar (`muted`), outline, danger.
- **Input:** înălțime 48, bordură 1 px `input`, rază 12, text 16; focus: bordură 1,5 px `primary`.
- **Iconiță în rând:** 36 × 36, rază 10, fundal `muted`.
- **Bara de navigare (mobil):** înălțime 68; 5 destinații: Acasă, Tranzacții, butonul „Adaugă” (52 × 52, rază 16, `primary`), De confirmat (cu badge numeric), Mai mult. Eticheta activă 11/600 `primary`, restul `muted-foreground`.
- **Desktop:** sidebar stânga de 248 px, cu aceleași destinații plus Rapoarte și Import.
- **Logo:** cerc cu contur de 3 px și un sfert umplut, în `primary`, plus wordmark „Rămas” 700.

## Ecrane exportate

Exporturile sunt în `docs/design/screens/`, câte unul pe planșă (de ex. `A — Autentificare.png` conține A1–A4). Indexul planșă → ID-uri e în `docs/design/mockup.md`.
