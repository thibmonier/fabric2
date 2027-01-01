# TASK-423: Maquettes des accueils sans alerte et du bandeau de contrôle en retard

## Métadonnées
- **ID**: TASK-423
- **US**: US-055
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Produire dans le canvas, dans la charte et les tokens : carte « Alertes » de l'accueil du chef de projet et du directeur à l'état « Aucune alerte » avec les cinq prochaines échéances et « Dernier contrôle des alertes : … » ; état « jamais contrôlé » ; bandeau « Aucun contrôle des alertes depuis 25 h » de l'accueil de l'administrateur ; clair, sombre, 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/accueil-chef-de-projet-sans-alerte.html`
- `design/maquettes/accueil-chef-de-projet-sans-alerte-sombre.html`
- `design/maquettes/accueil-administrateur-controle-retard.html`
- `design/maquettes/accueil-administrateur-controle-retard-sombre.html`
- `project-management/backlog/user-stories/US-055-accueil-sans-alerte.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
