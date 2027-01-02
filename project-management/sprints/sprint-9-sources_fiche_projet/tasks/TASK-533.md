# TASK-533: Maquette du bandeau « source indisponible, dernière valeur connue »

## Métadonnées
- **ID**: TASK-533
- **US**: US-068
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Produire dans le canvas, dans la charte et les tokens : bandeau commun de la coque (icône et texte, jamais la couleur seule) « Valeurs au 08/01 à 06:00 : la source Float est indisponible », version à deux sources, ligne d'état dans `fraicheur-sources`, état « Aucune donnée importée » avec lien vers Imports ; clair, sombre, 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/source-indisponible.html`
- `design/maquettes/source-indisponible-sombre.html`
- `design/maquettes/source-indisponible-mobile.html`
- `design/maquettes/fraicheur-sources-indisponible.html`
- `project-management/backlog/user-stories/US-068-derniere-valeur-connue.md`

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

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
