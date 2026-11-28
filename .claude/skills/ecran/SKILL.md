---
name: ecran
description: Implementează un ecran Rămas din mockup după ID (ex. D1, T2, Im3) - React + TS, shadcn/ui, token-uri, toate stările, mobil 390 px, texte în română. Folosește-l pentru orice ecran sau componentă de UI nouă.
argument-hint: [ID-ecran]
---

Implementezi ecranul **$ARGUMENTS** (dacă nu e dat, ia ID-urile din pasul curent al modulului).

## 1. Sursele
- `docs/design/mockup.md`: legătura cu mockup-ul și indexul ecranelor.
- `docs/design/screens/<ID>-*.png`: exportul ecranului (inclusiv variantele: gol, încărcare, eroare, negativ, întunecat). Citește imaginile.
- `docs/design/tokens.md`: culori, tipografie, spațieri, raze.
- `docs/design/prompt-claude-design.md`: comportamentul descris pentru ID-ul respectiv.

Dacă exportul lipsește, **te oprești** și ceri utilizatorului să-l pună în `docs/design/screens/`. Nu inventezi aspectul.

## 2. Reguli de implementare
- **Token-uri, nu valori brute:** fără culori hex sau pixeli aleși ad-hoc în componente; folosești variabilele/clasele Tailwind generate din `tokens.md`.
- **Componente shadcn/ui** existente înainte de componente noi. Adăugarea uneia (`npx shadcn add …`) cere aprobare.
- **Date:** TanStack Query (un hook per resursă, ex. `useCycleSummary`), prin clientul API comun (CSRF, 401, 419).
- **Formulare:** react-hook-form + zod; sume cu `parseToMinor` și `inputmode="decimal"` (skill-ul `bani`).
- **Date calendaristice:** date-fns cu locale `ro`.
- **Texte:** toate în fișierul central de string-uri, în română, cu diacritice (ș, ț cu virgulă, nu cu sedilă). Niciun text hardcodat în JSX.
- **Cifre:** `font-variant-numeric: tabular-nums`; cheltuielile nu sunt roșii (doar disponibilul negativ e semnalat), plățile planificate au contur punctat, ca în mockup.

## 3. Stările obligatorii
Pentru fiecare ecran cu date: **încărcare**, **gol**, **eroare** (cu „Încearcă din nou”), și varianta specială din mockup dacă există (ex. disponibil negativ pe D1).

## 4. Verificare
- Mobil întâi: arată corect la **390 px**, apoi pe desktop la 1440 px dacă ecranul are variantă desktop (D1, T1, Rp1, Im*).
- Navigare cu tastatura, etichete pe toate câmpurile, contrast conform mockup-ului.
- Un test Vitest + Testing Library pentru logica de afișare (ex. starea goală, formatul sumelor).
- În raport: ID-ul ecranului, ce stări ai implementat și orice diferență față de mockup, cu motivul.
