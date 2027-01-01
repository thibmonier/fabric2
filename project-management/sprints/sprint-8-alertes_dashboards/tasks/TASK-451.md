# TASK-451: Behat de cohérence accueil / dashboards

## Métadonnées
- **ID**: TASK-451
- **US**: US-059
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-450
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-4 ; un chiffre qui change (échéance facturée en plus) change sur l'accueil ET sur le dashboard ; parité API de l'accueil ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/accueil/coherence-dashboards.feature`
- `tests/Behat/AccueilContext.php`
- `tests/Integration/Parite/`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
