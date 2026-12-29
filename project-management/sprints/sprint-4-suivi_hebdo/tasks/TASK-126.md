# TASK-126: Aperçu HTTP partagé avec les workers

## Métadonnées
- **ID**: TASK-126
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Servir l'application sur le port 8080 (Docker Compose) avec un certificat accepté par les navigateurs des workers ou en HTTP local, et documenter l'URL dans la consigne des lanes d'écrans (action 2 de la rétro du sprint 3).

## Fichiers à créer ou modifier

- `compose.yaml`
- `README.md`
- `project-management/definition-of-done.md`

## Critères de validation

- [ ] un worker ouvre l'aperçu et compare un écran à sa maquette
- [ ] chaque fiche d'écran liste les écarts observés par le worker

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
