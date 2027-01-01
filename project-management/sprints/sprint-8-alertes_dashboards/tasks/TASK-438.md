# TASK-438: Jeu fictif : douze projets actifs, trois critiques, deux types de contrat

## Métadonnées
- **ID**: TASK-438
- **US**: US-057
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-431
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Vérifier et compléter le jeu fictif pour que le dashboard montre 3 critiques, 3 à surveiller, 6 sous contrôle, des types forfait, régie, Run/TMA et centre de services, des chefs de projet différents, dates relatives, sans casser les écrans existants ; documenter toute colonne dans `docs/format-commun.md`.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `fixtures/csv/`
- `docs/format-commun.md`
- `tests/Integration/Integration/JeuFictifTest.php`

## Critères de validation

- [ ] la démonstration montre les trois niveaux de santé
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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
