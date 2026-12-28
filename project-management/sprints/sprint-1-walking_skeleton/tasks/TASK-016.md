# TASK-016: Handler Messenger ImporterLot

## Métadonnées
- **ID**: TASK-016
- **US**: US-002
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-015
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Message et handler `ImporterLot` (transport Doctrine) : validation, écriture par paquets de 500 en transaction, statut « appliqué », fichier supprimé après traitement. Horloge injectée.

## Fichiers à créer ou modifier

- `src/Integration/Application/ImporterLot/`
- `config/packages/messenger.yaml`

## Critères de validation

- [x] CA-1 : 1 000 lignes appliquées en tâche de fond
- [x] fichier supprimé

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
