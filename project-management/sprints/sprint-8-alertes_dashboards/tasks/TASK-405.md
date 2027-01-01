# TASK-405: ADR-013 : contrôle périodique des alertes, report et surveillance

## Métadonnées
- **ID**: TASK-405
- **US**: US-056
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Décisions : contrôle toutes les heures (`every 1 hour`) de tous les projets ; table `controle_alertes` (début, fin, projets évalués, échecs, résultat `reussi|partiel|echec`) ; surveillance = dernier contrôle `reussi` plus vieux que 24 h ; levée du report d'une alerte (date atteinte ou niveau plus grave que `niveau_au_report`) ; alerte accusée conservée dans le compte. Alternatives écartées : cron système, alerte dans la table `alerte`. À valider avec le PO.

## Fichiers à créer ou modifier

- `docs/adr/ADR-013-controle-alertes.md`
- `project-management/backlog/user-stories/US-056-surveiller-controle-alertes.md`
- `project-management/backlog/user-stories/US-054-accuser-reporter-alerte.md`
- `project-management/tech-spec.md`

## Critères de validation

- [ ] ADR-013 au statut accepté
- [ ] règle de levée du report validée par le PO

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
