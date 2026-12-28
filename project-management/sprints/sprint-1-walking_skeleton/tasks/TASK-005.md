# TASK-005: Déploiement demo sur Railway

## Métadonnées
- **ID**: TASK-005
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-004
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Déployer l'image de la CI sur l'environnement demo (service web, service worker, PostgreSQL), migrations appliquées au déploiement, données fictives seulement. Secrets dans les variables Railway.

## Fichiers à créer ou modifier

- `railway.json (ou railway.toml)`
- `.github/workflows/deploy.yml`

## Critères de validation

- [ ] URL demo répond
- [ ] migrations appliquées
- [ ] aucun secret dans le dépôt

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
