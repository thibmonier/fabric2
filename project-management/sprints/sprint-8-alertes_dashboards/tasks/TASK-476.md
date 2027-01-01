# TASK-476: Jeu fictif : temps par personne et une semaine non saisie

## Métadonnées
- **ID**: TASK-476
- **US**: US-062
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-472
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Vérifier que le projet de démonstration a des temps sur huit semaines pour plusieurs personnes et profils, et une semaine d'affectation ferme sans temps ; dates relatives, rechargeable.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `fixtures/csv/`
- `tests/Integration/Integration/JeuFictifTest.php`

## Critères de validation

- [ ] un signalement visible à la démonstration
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
