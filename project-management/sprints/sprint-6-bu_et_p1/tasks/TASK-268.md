# TASK-268: Behat de la fiche et des sous-écrans, parité écran/API

## Métadonnées
- **ID**: TASK-268
- **US**: US-040
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-263, TASK-264, TASK-265, TASK-266, TASK-267
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

CA-1 à CA-4 : ordre des sections, liens vers les cinq écrans, indicateur « Facturé » ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; axe-core sur la fiche et les cinq sous-écrans, en clair et en sombre ; contrôle de non-régression : aucun scénario de fiche supprimé sans équivalent sur son sous-écran.

## Fichiers à créer ou modifier

- `features/projet/fiche-projet.feature`
- `features/projet/sous-ecrans.feature`
- `tests/Behat/FicheProjetContext.php`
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
