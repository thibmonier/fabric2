# TASK-286: Behat fraîcheur par source et parité écran/API

## Métadonnées
- **ID**: TASK-286
- **US**: US-023
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-284, TASK-285
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/integration/fraicheur.feature`
- `tests/Behat/FraicheurContext.php`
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

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
