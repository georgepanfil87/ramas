---
name: incheie-pas
description: Încheie pasul curent din planul Rămas - verificări, revizie de domeniu și securitate, Definition of Done, PROGRESS.md, commit, apoi oprire.
disable-model-invocation: true
allowed-tools: Read, Grep, Glob, Edit(docs/PROGRESS.md), Bash(composer lint), Bash(composer stan), Bash(composer test), Bash(npm run typecheck), Bash(npm run lint), Bash(npm run test), Bash(git status), Bash(git diff *), Bash(git add *), Bash(git commit *), Bash(git log *)
---

Închei pasul de pe branch-ul curent. Ordinea contează.

## 1. Verificări
Rulează skill-ul `verifica`. Dacă ceva pică, repari (doar în fișierele pasului) și reiei. Nu treci mai departe cu ❌.

## 2. Revizie independentă
Pe `git diff main...HEAD` plus modificările necomise, delegă în paralel:
- subagentul **revizor-domeniu**: conformitatea cu `docs/domeniu.md` și regulile banilor;
- subagentul **revizor-securitate**: izolare, loguri, date personale.

Rezolvă tot ce e marcat **blocant**. Restul îl treci în raport.

## 3. Definition of Done (`CLAUDE.md` §2)
Bifează fiecare punct **cu dovada lui**, nu din memorie:

- [ ] Criteriile de acceptare: fiecare, cu testul sau verificarea care o demonstrează.
- [ ] Teste unit pentru logica nouă de domeniu; feature + izolare pentru fiecare endpoint nou (numele testelor).
- [ ] Lint, type-check și teste trec (tabelul de la pasul 1).
- [ ] UI conform mockup-ului, verificat la 390 px (ID-urile ecranelor).
- [ ] Textele UI noi sunt în fișierul central de string-uri, cu diacritice.
- [ ] `.env.example` actualizat, dacă au apărut variabile noi.

Dacă un punct nu poate fi bifat, te oprești și explici de ce.

## 4. `docs/PROGRESS.md`
Adaugă la final:

```markdown
## <Mx> · Pasul <k> — <titlu> · <data, YYYY-MM-DD>
- Branch: `m…/pas-…` · commit `<hash scurt>`
- Făcut: …
- Teste: <nr. Pest> Pest, <nr. Vitest> Vitest, toate trec
- Criterii de acceptare: toate ✅
- Note din revizie (neblocante): …
- Întrebări deschise / propuneri de modificare a docs: …
```

## 5. Commit
- `git add` pe fișiere numite (nu `-A`), inclusiv `docs/PROGRESS.md`.
- Mesaj Conventional Commits în engleză: `feat(m3): installment split algorithm`.
- **Fără push, fără merge.**

## 6. Raportul final și oprirea
Afișează raportul (ce s-a făcut, tabelul de verificări, criteriile bifate, întrebările deschise), apoi **te oprești**. Următorul pas începe doar când utilizatorul scrie `/pas …` sau „continuă”.
