# TASK-193: Contextes Behat chargés par motif

## Métadonnées
- **ID**: TASK-193
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`behat.dist.php` énumère 22 contextes (4 fichiers en conflit par fusion au sprint 4). Remplacer la liste par un balayage de `tests/Behat/*Context.php` (classes finales à constructeur injectable) : un nouveau contexte n'a plus à être déclaré. Garder l'ordre déterministe (tri alphabétique) et un test qui échoue si un `*Context.php` n'est pas chargé (action 1 de la rétro du sprint 4).

## Fichiers à créer ou modifier

- `behat.dist.php`
- `tests/Behat/`
- `Tools/verifier-etapes-behat.php`

## Critères de validation

- [ ] ajouter un contexte ne modifie plus `behat.dist.php`
- [ ] `composer etapes-behat` et `composer behat` verts à l'identique
- [ ] contrôle de chargement testé

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
