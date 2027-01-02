# TASK-490: Maquettes de la barre d'onglets : Point hebdomadaire, Échéancier, 375 px

## Métadonnées
- **ID**: TASK-490
- **US**: US-064
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Les maquettes `fiche-projet*`, `staffing-projet*` et `fiche-projet-temps*` montrent la barre d'onglets ; `point-hebdomadaire*` et `echeancier-projet*` ne la montrent pas, et aucune maquette ne la montre à 375 px. Produire dans le canvas, dans la charte et les tokens : la barre sur le point hebdomadaire et l'échéancier (clair, sombre), la barre défilante à 375 px avec l'onglet courant visible, l'emplacement du reste à faire, des notes et de l'arbitrage dans l'onglet Synthèse. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/point-hebdomadaire-onglets.html`
- `design/maquettes/echeancier-projet-onglets.html`
- `design/maquettes/fiche-projet-onglets-mobile.html`
- `design/maquettes/fiche-projet-onglets-mobile-sombre.html`
- `project-management/backlog/user-stories/US-064-onglets-fiche-projet.md`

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

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
