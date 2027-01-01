# TASK-471: Maquettes du détail des temps du projet

## Métadonnées
- **ID**: TASK-471
- **US**: US-062
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Produire dans le canvas, dans la charte et les tokens : sous-écran « Temps » de la fiche projet, choix du découpage (personne, profil, lot) et de la période, tableau personnes (ou profils, lots) × semaines avec totaux, signalement « ◆ 3 j non saisis » en texte, états « Aucun temps importé » et « Temps non saisis » ; clair, sombre, 375 px (tableau défilant atteignable au clavier). À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/temps-projet.html`
- `design/maquettes/temps-projet-sombre.html`
- `design/maquettes/temps-projet-mobile.html`
- `design/maquettes/temps-projet-aucun-temps.html`
- `project-management/backlog/user-stories/US-062-detail-temps-projet.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile, aucun temps)
- [ ] écart admis : temps non validés (source)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
