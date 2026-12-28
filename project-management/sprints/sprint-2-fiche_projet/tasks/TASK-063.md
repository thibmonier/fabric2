# TASK-063: Politique de masquage des coûts individuels

## Métadonnées
- **ID**: TASK-063
- **US**: US-008
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-061, TASK-062
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`PolitiqueMasquage` (module Acces) : un coût ou une marge qui révélerait le coût d'une personne (moins de 3 personnes) est « masqué » avec la raison, appliqué dans la requête avant sérialisation ; tests de déduction par différence.

## Fichiers à créer ou modifier

- `src/Acces/Domain/`
- `src/Projet/Application/`

## Critères de validation

- [ ] CA-4 couvert à l'écran et dans l'API
- [ ] 100 % des droits touchés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
