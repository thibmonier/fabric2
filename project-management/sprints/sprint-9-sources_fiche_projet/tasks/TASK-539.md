# TASK-539: Maquette de l'écran « Écarts entre sources »

## Métadonnées
- **ID**: TASK-539
- **US**: US-069
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Produire dans le canvas, dans la charte et les tokens : écran `/imports/ecarts` (tolérance nommée, tableau personne, projet, semaine, valeur de chaque source avec sa date, filtre par projet et par semaine), état « Aucun écart entre les sources », lien depuis l'écran Imports et depuis la liste des sources ; clair, sombre, 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/ecarts-sources.html`
- `design/maquettes/ecarts-sources-sombre.html`
- `design/maquettes/ecarts-sources-mobile.html`
- `design/maquettes/ecarts-sources-aucun.html`
- `project-management/backlog/user-stories/US-069-ecarts-entre-sources.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile, aucun écart)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
