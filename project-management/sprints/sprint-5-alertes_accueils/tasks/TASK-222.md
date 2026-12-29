# TASK-222: DetailAlerte et liste complète paginée

## Métadonnées
- **ID**: TASK-222
- **US**: US-017
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-221
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Handlers `DetailAlerte` et `ListerAlertes` (filtre par gravité, pagination) ; 403 sur l'alerte d'un projet hors périmètre, avec le voter existant du projet.

## Fichiers à créer ou modifier

- `src/Projet/Application/DetailAlerte/`
- `src/Projet/Application/ListerAlertes/`
- `src/Acces/Infrastructure/Security/ProjetVoter.php`

## Critères de validation

- [ ] CA-2 et CA-5 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
