# TASK-355: Jeu fictif : affectations provisoires, congés, personnes libres et surchargées

## Métadonnées
- **ID**: TASK-355
- **US**: US-046
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-347
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Étendre `GabaritDates` et les fixtures pour que l'écran montre : une personne libre, une sous-chargée, une au-dessus de 100 %, des affectations provisoires, des congés répartis sur l'horizon, des profils inégalement couverts, et un mois avec échéances prévues et des personnes sans mission pour l'US-044. Dates relatives, aucune donnée réelle ; documenter toute colonne dans `docs/format-commun.md`.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `src/Integration/Infrastructure/Fixtures/GabaritDates.php`
- `fixtures/csv/08-affectations.csv`
- `fixtures/csv/09-absences.csv`
- `docs/format-commun.md`

## Critères de validation

- [ ] la démonstration montre les trois états d'occupation et du provisoire
- [ ] suite de fixtures verte
- [ ] rechargeable sans doublon

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
