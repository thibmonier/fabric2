# TASK-420: Jeu fictif : une alerte accusée, une reportée, une revenue

## Métadonnées
- **ID**: TASK-420
- **US**: US-054
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-414
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Fixtures d'alertes pour la démonstration : une accusée, une reportée dans 5 jours, une dont le report vient d'être levé par aggravation ; dates relatives, rechargeables, sans casser les scénarios d'accueil.

## Fichiers à créer ou modifier

- `src/Projet/Infrastructure/Fixtures/AlertesFixtures.php`
- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`

## Critères de validation

- [ ] trois états visibles à la démonstration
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
