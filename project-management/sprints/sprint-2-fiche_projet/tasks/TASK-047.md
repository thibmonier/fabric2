# TASK-047: Tests de US-021 et contrastes

## Métadonnées
- **ID**: TASK-047
- **US**: US-021
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-046
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Scénarios Behat CA-1 à CA-4 ; axe-core : aucun contraste texte/fond sous 4,5:1 dans les deux thèmes (CA-5).

## Fichiers à créer ou modifier

- `features/acces/theme.feature`
- `Tools/axe-audit.mjs`

## Critères de validation

- [ ] 5 critères verts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
