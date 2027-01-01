# TASK-392: Maquette de l'en-tête de la coque à 375 px

## Métadonnées
- **ID**: TASK-392
- **US**: US-053
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

L'en-tête mobile (recherche, fraîcheur, thème, profil) occupe ≈ 420 px avant le titre (audit UX du sprint 7, constat 13). Produire dans le canvas, dans la charte et les tokens : en-tête replié à 375 px en clair et en sombre (menu pour thème et profil, recherche sous icône, fraîcheur en ligne secondaire). À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/entete-mobile.html`
- `design/maquettes/entete-mobile-sombre.html`
- `project-management/backlog/user-stories/US-053-constats-mineurs-audits-s7.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
