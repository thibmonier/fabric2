# TASK-196: Plages d'horodatage de migrations par lane et php -l après fusion

## Métadonnées
- **ID**: TASK-196
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Consigne et contrôle : chaque lane reçoit une plage de préfixes `Version2026…` (ex. lane A `…10xxxx`, lane B `…11xxxx`) ; `Tools/verifier-migrations.php` échoue sur une version en double, hors plage de la lane ou illisible ; `Tools/verifier-avant-push.sh` lance `php -l` sur tous les fichiers PHP modifiés par la fusion (action 2 de la rétro du sprint 4).

## Fichiers à créer ou modifier

- `Tools/verifier-migrations.php`
- `Tools/verifier-avant-push.sh`
- `Tools/creer-worktree-lane.sh`
- `project-management/README.md`
- `composer.json`

## Critères de validation

- [ ] le contrôle échoue sur un doublon et sur une version hors plage (testé)
- [ ] `php -l` échoue sur un fichier PHP cassé par une résolution de conflit (testé)
- [ ] 0 migration en double et 0 erreur de syntaxe à la fusion des lanes du sprint 5

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
