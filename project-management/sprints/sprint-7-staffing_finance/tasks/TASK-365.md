# TASK-365: Behat de la déclaration d'un besoin et parité écran/API

## Métadonnées
- **ID**: TASK-365
- **US**: US-047
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-363, TASK-364
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

CA-1 à CA-4 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; axe-core dans les deux thèmes ; le besoin déclaré apparaît sur l'écran du directeur (US-046).

## Fichiers à créer ou modifier

- `features/projet/besoin.feature`
- `tests/Behat/BesoinContext.php`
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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
