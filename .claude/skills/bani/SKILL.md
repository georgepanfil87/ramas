---
name: bani
description: Reguli pentru orice cod care atinge sume, monede, cursuri BNR, rate sau calculul „Disponibil” în Rămas (backend și frontend). Folosește-l înainte să scrii migrații cu sume, servicii din app/Domain, câmpuri de sumă sau formatare de bani.
---

Sursa de adevăr e `docs/domeniu.md` (§1 bani, §2 monede și BNR, §4 recurențe, §5 rate, §6 ciclu, §8 formula „Disponibil”). Skill-ul ăsta nu o înlocuiește: îți spune **cum** aplici regulile în cod. Dacă ceva de aici pare să contrazică `domeniu.md`, câștigă `domeniu.md`, iar tu semnalezi conflictul.

## Reguli care nu se negociază
1. **Banii sunt întregi în subunități.** Coloane `*_minor` de tip `bigInteger`, plus `currency` `char(3)`. Niciodată `float`, `double`, `decimal` pentru sume. În TypeScript, sumele circulă ca `number` întreg (sau string, dacă `domeniu.md` §1 spune așa), niciodată cu zecimale.
2. **Aritmetica în PHP se face cu `brick/money`.** `Money::ofMinor($minor, $currency)`, `plus`, `minus`, `multipliedBy` cu `RoundingMode` explicit. Nicio împărțire „de mână” cu `/`.
3. **Împărțirea în rate** (ex. 2.000 lei în 3 rate) folosește algoritmul din `domeniu.md` §5, implementat o singură dată în `app/Domain/Installments`. Simulatorul (M4) și planurile reale cheamă **același** cod. Suma ratelor = totalul, la ban.
4. **Cursul BNR** e cel din data tranzacției, cu regula de weekend/sărbătoare din `domeniu.md` §2, cache-uit în DB, descărcat la cerere (fără cron). Cursul în sine poate fi `decimal`; **suma convertită** se stochează în minor, rotunjită o singură dată, după regula din §2.
5. **„Azi” și ciclurile** se calculează în `users.timezone`. Datele fără oră sunt `date`, nu `datetime`.
6. **Recurențele și ratele se materializează leneș**, la cerere, în serviciul din `app/Domain/Recurrence`. Nu exista cron, nici job programat.
7. **Nu loga niciodată sume** sau descrieri (`CLAUDE.md` §6).

## Frontend: parsare și afișare fără float
Pune helper-ele într-un singur modul (ex. `resources/js/lib/money.ts`) și testează-le cu Vitest:

```ts
// useGrouping 'always': altfel 'ro-RO' scrie 1500 fără punct.
const intFmt = new Intl.NumberFormat('ro-RO', { maximumFractionDigits: 0, useGrouping: 'always' });

/** 150000 -> "1.500,00"; -24000 -> "−240,00" (fără monedă; o adaugă componenta) */
export function formatMinor(minor: number): string {
  const sign = minor < 0 ? '−' : '';
  const abs = Math.abs(minor);
  return sign + intFmt.format(Math.trunc(abs / 100)) + ',' + String(abs % 100).padStart(2, '0');
}

/** "1.500,5" / "1500.50" / "1 500,50" -> 150050; null dacă e invalid. Fără parseFloat. */
export function parseToMinor(input: string): number | null {
  const s = input.trim().replace(/[\s .](?=\d{3}(\D|$))/g, '').replace(',', '.');
  const m = /^(-)?(\d+)(?:\.(\d{1,2}))?$/.exec(s);
  if (!m) return null;
  const minor = Number(m[2]) * 100 + Number((m[3] ?? '').padEnd(2, '0'));
  return m[1] ? -minor : minor;
}
```

Câmpurile de sumă: `inputmode="decimal"`, validare zod pe rezultatul `parseToMinor`, nu pe string.

## Teste minime pentru orice cod nou cu bani
- valori la limită: 0, 1 ban, sume negative, sume mari (> 2³¹);
- împărțiri care nu se divid exact (100,00 în 3 rate);
- monedă străină cu conversie la o dată de weekend;
- scenariile numerice din `domeniu.md` care ating codul tău (skill-ul `scenariu-domeniu`).

Hook-ul `format-and-check.sh` semnalează automat `float`/`decimal`/`parseFloat`/`toFixed` în fișierele de cod. Dacă e un fals pozitiv, explică în raport.
