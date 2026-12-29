# TASK-208: Règles de dérive et de consommé supérieur au budget

## Métadonnées
- **ID**: TASK-208
- **US**: US-016
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-206
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Domaine pur : interface `RegleAlerte`, `RegleDeriveBudget` (orange à 5 %, rouge à 10 %, lecture des seuils), `RegleConsommeSuperieurBudget` (remplace `SeuilCritique`, le `shortcut:` du sprint 4), `StatutCalcule` (vert, orange, rouge = niveau le plus grave) et `EvaluerRegles`. Tests paramétrés sur le tableau du CDC §10, à 100 %.

## Fichiers à créer ou modifier

- `src/Projet/Domain/RegleAlerte.php`
- `src/Projet/Domain/RegleDeriveBudget.php`
- `src/Projet/Domain/RegleConsommeSuperieurBudget.php`
- `src/Projet/Domain/StatutCalcule.php`
- `src/Projet/Domain/EvaluerRegles.php`
- `tests/Unit/Projet/Domain/`

## Critères de validation

- [ ] CA-1 et CA-2 couverts
- [ ] tests paramétrés sur le tableau des seuils
- [ ] règles testées à 100 %

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
