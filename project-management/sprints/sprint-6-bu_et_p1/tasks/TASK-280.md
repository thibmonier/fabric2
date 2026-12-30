# TASK-280: Behat chiffres de la BU, parité écran/API et performance

## Métadonnées
- **ID**: TASK-280
- **US**: US-020
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-276, TASK-279, TASK-277
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; accueil du directeur < 2 s (p95) et ≤ 15 requêtes SQL avec le bloc ; axe-core dans les deux thèmes. Contexte `ChiffresBuContext` (chargé par motif).

## Fichiers à créer ou modifier

- `features/accueil/chiffres-bu.feature`
- `tests/Behat/ChiffresBuContext.php`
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
