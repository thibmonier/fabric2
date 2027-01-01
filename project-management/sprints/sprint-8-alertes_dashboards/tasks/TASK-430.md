# TASK-430: Compléter l'ADR-012 : formules du dashboard Projets et règle de cohérence accueil / dashboards

## Métadonnées
- **ID**: TASK-430
- **US**: US-057
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Ajouter à l'ADR-012 : santé par projet (`Statut`), atterrissage total et dérive totale (somme des atterrissages ÷ somme des vendus), marge à terminaison agrégée et marge vendue, seuil de dérive de 10 % (lu dans `seuil`), règle « une seule source par chiffre » et tableau chiffre de l'accueil → dashboard (US-059). Valider avec le PO.

## Fichiers à créer ou modifier

- `docs/adr/ADR-012-ecrans-staffing-finance.md`
- `project-management/backlog/user-stories/US-057-dashboard-projets.md`
- `project-management/backlog/user-stories/US-059-accueil-directeur-dashboards.md`

## Critères de validation

- [ ] tableau formule / source / seuil validé par le PO
- [ ] tableau chiffre d'accueil → dashboard posé

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
