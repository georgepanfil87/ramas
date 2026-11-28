---
name: verifica
description: Rulează toate verificările standard Rămas (Pint, Larastan, Pest, tsc, ESLint, Vitest) și raportează rezultatul. Folosește-l după orice modificare de cod și înainte de commit.
allowed-tools: Bash(composer lint), Bash(composer stan), Bash(composer test), Bash(composer test *), Bash(npm run typecheck), Bash(npm run lint), Bash(npm run test)
---

Rulează comenzile standard din `CLAUDE.md` §7, **toate**, chiar dacă una pică:

1. `composer lint`
2. `composer stan`
3. `composer test`
4. `npm run typecheck`
5. `npm run lint`
6. `npm run test`

Raportează ca tabel:

| Comandă | Rezultat | Detalii |
|---|---|---|
| `composer lint` | ✅ / ❌ | nr. fișiere cu probleme |
| … | | |

Pentru fiecare ❌: primul mesaj de eroare relevant, cu fișier și linie.

Reguli:
- Repari doar erorile din fișierele atinse în pasul curent. Erorile preexistente le raportezi, nu le repari (ar fi refactorizare neanunțată, `CLAUDE.md` §1.5).
- Nu dezactivezi reguli de lint, nu cobori nivelul Larastan, nu marchezi teste ca `skip` ca să treacă.
- Un test de scenariu din `docs/domeniu.md` care pică **nu** se repară schimbând valoarea așteptată. Vezi skill-ul `scenariu-domeniu`.
