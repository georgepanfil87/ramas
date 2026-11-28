# Mockup Rămas

**Mockup-ul complet (Claude Design):** https://claude.ai/artifact/VKSuB3Fna9gg8fRPyHDoVQ

Claude Code nu poate deschide linkul de mai sus. Sursa pentru implementare sunt exporturile din `screens/`.

## Planșe și ecrane

| Planșă | ID-uri | Variante |
|---|---|---|
| Design system | — | token-uri, componente → `tokens.md` |
| A — Autentificare | A1–A4 | |
| O — Onboarding | O* | |
| D — Acasă (mobil) | D1, D2, D3 | gol, încărcare, eroare, disponibil negativ, întunecat |
| D1 Dashboard 🖥 | D1 desktop | |
| T — Tranzacții (mobil) | T1, T2, … | întunecat |
| T1 Listă tranzacții 🖥 | T1 desktop | |
| C — De confirmat · R — Recurențe | C*, R* | |
| I — Rate și datorii · P — Prognoză | I*, P1, P2 | |
| B — Scanare bon | B1–B4 | |
| S — Mai mult și setări | S* | |
| X — Stări globale | X1–X4 | |
| Rp1 Rapoarte ciclu 🖥 | Rp1 | |
| Im — Import extras bancar 🖥 | Im1–Im4 | |

## Exporturi (`screens/`)
Un PNG per ecran și variantă, numit după ID:

```
screens/
├── D1-dashboard.png
├── D1-dashboard-gol.png
├── D1-dashboard-negativ.png
├── D1-dashboard-dark.png
├── D1-dashboard-desktop.png
├── T2-adauga-tranzactie.png
└── …
```

Exportă cel puțin ecranele modulului următor înainte să pornești `/pas` pe el.
