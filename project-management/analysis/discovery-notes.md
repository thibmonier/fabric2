# Notes de découverte — PRD du prototype

> 2026-12-28 · `/bear-workflow:plan --only=prd`

## Sources lues

| Source | Usage |
| --- | --- |
| `Cahier des charges — Pilotage de La Fabrique/…md` (667 lignes, sections 1 à 18) | Source unique des exigences et de leurs références |
| `project-management/analysis/*.md` (recherche du 2026-12-28) | Contraintes, risques, options techniques |
| `design/maquettes/` (18 fichiers HTML) | Périmètre visuel validé le 24/12/2026 ; présence d'un écran de saisie du reste à faire |
| `.bear-craft/marketplace/plugins/bear-workflow/templates/project/prd.md` | Structure du PRD |
| `.bmad/gates/prd-gate.yaml` | Critères de la porte PRD |

Aucun `README.md`, aucun dossier `docs/`, aucun code : projet entièrement nouveau.

## Décisions de clarification (utilisateur, 2026-12-28)

| Question | Décision | Conséquence |
| --- | --- | --- |
| PRJ-03 (saisie du RAF) est maquetté mais absent du périmètre écrit du prototype | **P0 prototype** | FR-003 ; l'atterrissage et la dérive reposent sur un RAF saisi |
| IA-01 sert à PT-07, non bloquant | **P1 prototype** | FR-030, réalisé après les P0 ; repli sans IA |
| Temps disponible par semaine | **Inconnu** | Aucun jalon daté ; temps mesuré par récit (PT-08) |
| Portée de la recherche | Lot 0 + lot 1 | Exigences du lot 1 en P2 (FR-040 à FR-060), sans story avant la décision |

## Choix de rédaction

- Une FR par référence du CDC, sauf DES-01/02 et DES-03/04, regroupées par paire cohérente.
- FR-032 (connecteur Float) ajoutée en P1 : PT-03 figure dans les questions du prototype, sans exigence dédiée dans le périmètre.
- Les seuils PT-01 à PT-08 restent des propositions à valider avant de commencer (jalon M1).
