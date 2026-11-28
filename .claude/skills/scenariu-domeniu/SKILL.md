---
name: scenariu-domeniu
description: Transformă scenariile numerice din docs/domeniu.md în teste Pest cu valorile exacte și spune ce faci când un rezultat nu se potrivește. Folosește-l pentru CycleSummary, rate, recurențe, conversii BNR, prognoză și orice calcul cu cifre așteptate.
---

Scenariile numerice din `docs/domeniu.md` (inclusiv scenariul canonic din §9) sunt **teste obligatorii** (`CLAUDE.md` §5).

## Cum scrii testul
1. Găsește scenariul în `docs/domeniu.md` și citează în comentariul testului secțiunea exactă (ex. `// domeniu.md §9, ciclul 2`).
2. Construiește datele de intrare **exact** ca în scenariu, cu factory-uri sau cu `CanonicalScenarioSeeder` (dacă există deja). Data „de azi” se fixează cu `$this->travelTo(...)`, în fusul utilizatorului.
3. Valorile așteptate se scriu ca **întregi în subunități**, copiate din document: `3.095,01 lei` → `309501`.
4. Un `it()` per cifră importantă, ca un eșec să spună exact ce s-a stricat:

```php
// domeniu.md §9 — ciclul următor, fără simulator
it('computes next cycle free amount', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-09', 'Europe/Bucharest'));
    $user = seedCanonicalScenario();

    $forecast = app(Forecast::class)->forUser($user, cycles: 3);

    expect($forecast[1]->free->getMinorAmount()->toInt())->toBe(309501);
});
```

5. Testele de domeniu stau în `tests/Unit/Domain/…` și nu ating HTTP-ul.

## Când rezultatul nu se potrivește
**Nu schimbi niciodată valoarea așteptată ca să treacă testul.** Ordinea:
1. Verifică datele de intrare față de scenariu (dată, fus orar, curs, ordinea rotunjirilor).
2. Calculează de mână, pas cu pas, și compară cu fiecare termen intermediar din cod.
3. Dacă documentul pare să aibă o greșeală sau o ambiguitate: **te oprești**, arăți calculul tău lângă cel din document și propui 1–2 variante (`CLAUDE.md` §1.4). Documentul îl corectează utilizatorul.

## Fixture-uri
Sintetice, niciodată date reale: XML BNR inventat în `tests/Fixtures/bnr/`, CSV-uri bancare inventate în `tests/Fixtures/import/`, JSON de bon simulat în `tests/Fixtures/receipts/`. Fără apeluri de rețea în teste (`Http::fake()`).
