---
name: pas
description: Pornește un pas din planul Rămas (ex. /pas M3 2). Citește modulul și secțiunile din domeniu, verifică progresul, creează branch-ul și scrie planul pasului.
argument-hint: [modul] [pas]
arguments: [modul, pas]
disable-model-invocation: true
allowed-tools: Read, Glob, Grep, Bash(git status), Bash(git branch *), Bash(git switch *), Bash(git checkout -b *), Bash(git log *)
---

Pornești **$modul, pasul $pas**. Respectă `CLAUDE.md` §1 („Cum lucrezi”).

## 1. Verifică punctul de plecare
- `git status`: working tree curat. Dacă nu e, te oprești și spui ce e nesalvat.
- Citește `docs/PROGRESS.md`. Pasul anterior trebuie să fie marcat încheiat. Dacă nu e, te oprești și întrebi.
- Excepție pentru **M1, pasul 1**: dacă nu există încă repo git sau `docs/PROGRESS.md`, rulezi `git init -b main`, faci un commit inițial cu `CLAUDE.md`, `docs/` și `.claude/` (`chore: project docs and Claude Code config`) și continui. Pasul 1 creează `PROGRESS.md`.

## 2. Citește, în ordinea asta
1. Fișierul modulului: `docs/module/$modul-*.md`, în întregime, apoi secțiunea „Pasul $pas”.
2. Tot ce e listat în „Citește înainte” din tabelul modulului (secțiuni din `docs/domeniu.md`, `CLAUDE.md`, `docs/arhitectura.md`).
3. Dacă pasul are ecrane (rândul „Ecrane”), `docs/design/mockup.md` și exporturile din `docs/design/screens/` pentru ID-urile din pas.

Nu citi module viitoare. Nu implementa nimic din ele.

## 3. Creează branch-ul
`git switch main` și apoi `git checkout -b m{N}/pas-$pas-<descriere-scurta>` (ex. `m3/pas-2-installment-split`), descriere în engleză, kebab-case.

## 4. Scrie planul pasului
Afișează-l în formatul de mai jos, apoi începe implementarea:

```
## $modul · Pasul $pas — <titlu>
Branch: m…/pas-…
Fișiere atinse: …
Migrații: …
Endpoint-uri: …
Ecrane (ID): …
Teste: unit … / feature … / izolare … / Vitest …
Criterii de acceptare:
- [ ] … (copiate exact din modul)
Neclarități: … (sau „niciuna”)
```

Dacă la „Neclarități” ai ceva (o regulă din domeniu care pare greșită, incompletă, în conflict cu alta sau cu mockup-ul), **te oprești aici**, explici și propui 1–2 variante (`CLAUDE.md` §1.4). Nu alegi singur.

## 5. În timpul implementării
- Pentru bani, cursuri, rate: skill-ul `bani`.
- Pentru endpoint-uri: skill-ul `api-endpoint`.
- Pentru ecrane: skill-ul `ecran`.
- Pentru scenariile numerice din domeniu: skill-ul `scenariu-domeniu`.

Când toate criteriile sunt îndeplinite, utilizatorul rulează `/incheie-pas`.
