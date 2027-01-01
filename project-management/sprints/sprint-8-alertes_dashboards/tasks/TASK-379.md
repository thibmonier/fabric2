# TASK-379: Rapport d'audit en deux temps : constats au premier tiers du budget de tours

## Métadonnées
- **ID**: TASK-379
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Action 3 de la rétro du sprint 7. Modèle de rapport `Tools/modele-rapport-audit.md` (périmètre lu, constats classés, non vérifié) et consigne dans les agents d'audit : écrire un rapport partiel avant le premier tiers du budget de tours, le compléter ensuite ; un audit qui s'arrête sans rapport est relancé sur le reste du périmètre. Les deux passes de pré-clôture l'appliquent.

## Fichiers à créer ou modifier

- `Tools/modele-rapport-audit.md`
- `project-management/definition-of-done.md`
- `project-management/README.md`

## Critères de validation

- [ ] 2 audits sur 2 (sécurité, technique) avec un rapport, même partiel
- [ ] modèle joint à la pré-clôture

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
