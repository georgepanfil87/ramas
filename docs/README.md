# „Rămas” — documentația proiectului

Tracker de venituri, cheltuieli, recurențe și rate, cu răspuns imediat la întrebarea **„cât îmi rămâne după salariu?”**.

## Structura documentației

| Fișier | Conținut |
|---|---|
| `../CLAUDE.md` | Reguli de dezvoltare și implementare, Definition of Done, Git, teste, securitate |
| `arhitectura.md` | Decizii fixate, constrângeri Render/Neon, stack și librării permise, structura repo-ului, variabile de mediu |
| `domeniu.md` | **Sursa de adevăr:** bani, monede/BNR, entități, recurențe, rate, ciclu, formula „Disponibil”, scenarii de test |
| `module/M1-fundament.md` | Fundament, autentificare, deploy |
| `module/M2-tranzactii.md` | Bani, monede, conturi, categorii, tranzacții |
| `module/M3-recurente-rate.md` | Recurențe și rate |
| `module/M4-ciclu-dashboard.md` | Ciclul financiar, dashboard, prognoză, rapoarte |
| `module/M5-import-bonuri.md` | Import CSV și scanare bonuri |
| `module/M6-lansare.md` | Securitate, GDPR, PWA, lansare |
| `design/prompt-claude-design.md` | Promptul pentru mockup-ul din Claude Design (toate ecranele, cu ID-uri) |
| `design/tokens.md` | Design tokens extrase din mockup (îl completezi după design) |
| `design/screens/` | Exporturile ecranelor, numite după ID (`D1-dashboard.png` etc.) |
| `PROGRESS.md` | Jurnalul de progres, ținut la zi de Claude Code |

## Ordinea de lucru

1. **Design:** rulezi promptul din `design/prompt-claude-design.md` în Claude Design, ajustezi mockup-ul, exporți ecranele în `design/screens/` și completezi `design/tokens.md`.
2. **Implementare:** pornești Claude Code în rădăcina repo-ului, modul cu modul.

## Prompturi de pornire pentru Claude Code

Pentru primul modul:

> Citește `CLAUDE.md`, `docs/README.md`, `docs/arhitectura.md` și `docs/domeniu.md`. Apoi citește `docs/module/M1-fundament.md` și începe cu pasul 1. Respectă regulile din `CLAUDE.md`.

Pentru fiecare modul următor:

> Citește `docs/PROGRESS.md` și `docs/module/M{N}-....md`, plus secțiunile din `docs/domeniu.md` indicate în modul. Începe cu pasul 1.

După fiecare pas, revizuiești raportul și scrii **„continuă”** sau corecturile tale.

## Calendar

Estimările presupun ~10 ore pe săptămână. Start: luni, 30 noiembrie 2026.

| Modul | Efort | Interval | Deadline |
|---|---|---|---|
| Design (Claude Design) | ~3 h | 26 – 29 nov 2026 | duminică, 29 nov 2026 |
| M1 Fundament, auth și deploy | ~12 h | 30 nov – 11 dec | vineri, 11 dec 2026 |
| M2 Bani, monede și tranzacții | ~15 h | 14 – 23 dec | miercuri, 23 dec 2026 |
| *pauză de sărbători* | | 24 dec – 3 ian | |
| M3 Recurențe și rate | ~15 h | 4 – 15 ian | vineri, 15 ian 2027 |
| M4 Ciclu, dashboard și prognoză | ~12 h | 18 – 29 ian | vineri, 29 ian 2027 |
| M5 Import CSV și bonuri | ~15 h | 1 – 12 feb | vineri, 12 feb 2027 |
| M6 Securitate, GDPR, PWA și lansare | ~12 h | 15 – 26 feb | vineri, 26 feb 2027 |
| **Total** | **~84 h** | | |

## În afara scopului v1 (nu se implementează)

- Conectare directă la bănci (PSD2/Open Banking).
- Bugete comune sau gospodării cu mai mulți membri.
- Bugete pe categorii și alerte.
- Notificări email sau push programate (necesită cron).
- Scriere offline.
- Aplicații native.
- Subcategorii.
- Stocarea imaginilor de bon.
