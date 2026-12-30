# TASK-305: Behat synthèse IA, pseudonymisation et parité écran/API

## Métadonnées
- **ID**: TASK-305
- **US**: US-025
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-303, TASK-304
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

CA-1 à CA-5 avec l'adaptateur simulé ; le texte envoyé est capturé et vérifié (code, jamais le nom, aucun chiffre) ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/projet/synthese-ia.feature`
- `tests/Behat/SyntheseIaContext.php`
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
