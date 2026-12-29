# TASK-157: Behat point hebdomadaire, parité écran/API et mesure du temps

## Métadonnées
- **ID**: TASK-157
- **US**: US-011
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-156
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; mesure du temps de remplissage consignée pour la démonstration (KPI < 10 min) ; axe-core.

## Fichiers à créer ou modifier

- `features/projet/point-hebdo.feature`
- `tests/Behat/PointHebdoContext.php`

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

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
