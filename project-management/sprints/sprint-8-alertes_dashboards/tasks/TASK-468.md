# TASK-468: Jeu fictif : un projet couvert, un insuffisamment couvert, un sans reste à faire

## Métadonnées
- **ID**: TASK-468
- **US**: US-061
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-465
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Vérifier que le jeu fictif donne les trois états de la carte sans toucher aux montants d'accueil ; ajuster les affectations d'un projet si besoin, dates relatives.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `fixtures/csv/08-affectations.csv`
- `tests/Integration/Integration/JeuFictifTest.php`

## Critères de validation

- [ ] trois états visibles à la démonstration
- [ ] suite de fixtures verte

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
