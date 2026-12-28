# TASK-028: Script de vérification avant push

## Métadonnées
- **ID**: TASK-028
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Script `Tools/verifier-avant-push.sh` et script composer associé : lance la suite comme la CI (sans `.env.test`), vérifie que `KERNEL_CLASS` est déclaré et qu'aucun fichier requis par les tests n'est ignoré par Git. Documenté dans le README (action 3 de la rétro du sprint 1).

## Fichiers à créer ou modifier

- `Tools/verifier-avant-push.sh`
- `composer.json`
- `README.md`

## Critères de validation

- [ ] le script échoue si `.env.test` est requis ou si un fichier versionné requis manque (testé en le retirant)
- [ ] 0 échec CI dû à un fichier ignoré pendant le sprint 2

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
