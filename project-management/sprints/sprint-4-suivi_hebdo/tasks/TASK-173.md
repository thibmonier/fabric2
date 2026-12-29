# TASK-173: Ajout de note, recherche et filtre

## Métadonnées
- **ID**: TASK-173
- **US**: US-014
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-172
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Commande `AjouterNote` (contenu vide : 422 ; contenu jamais journalisé), requête `FilNotes` (`q`, `type`) sur PostgreSQL réel.

## Fichiers à créer ou modifier

- `src/Projet/Application/AjouterNote/`
- `src/Projet/Application/FilNotes/`

## Critères de validation

- [ ] CA-1 à CA-4 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
