# TASK-413: Maquettes « Accuser réception » et « Reporter » des alertes

## Métadonnées
- **ID**: TASK-413
- **US**: US-054
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Produire dans le canvas, dans la charte et les tokens : boutons sur la liste `alertes`, sur le détail `alerte-detail` et sur la carte « Alertes » de l'accueil du chef de projet ; formulaire de report (choix rapides « demain », « dans 3 jours », « dans 1 semaine » et date libre ≤ 30 jours) ; états « Accusée par … le … », « Reportée jusqu'au … », « De retour » et « Aggravée depuis le report » ; onglet « Reportées » ; clair, sombre et 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/alertes-report.html`
- `design/maquettes/alertes-report-sombre.html`
- `design/maquettes/alertes-report-mobile.html`
- `design/maquettes/alerte-detail-report.html`
- `project-management/backlog/user-stories/US-054-accuser-reporter-alerte.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile)
- [ ] écarts admis listés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
