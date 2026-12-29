# TASK-128: Rendre verifier-avant-push.sh réellement exécutable, assets compris

## Métadonnées
- **ID**: TASK-128
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Le script ne déplace plus `.env.test`, exécute `importmap:install` et `asset-map:compile` avant la suite, puis tourne de bout en bout dans Docker ; valide aussi le YAML de statut après écriture scriptée (action 1 du sprint 2, restée ouverte).

## Fichiers à créer ou modifier

- `Tools/verifier-avant-push.sh`
- `composer.json`
- `README.md`

## Critères de validation

- [ ] le script échoue sans `importmap:install` (testé)
- [ ] exécuté de bout en bout sur la branche du sprint
- [ ] preuve de l'exécution jointe à la revue

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
