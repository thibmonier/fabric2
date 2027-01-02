# TASK-498: « Marge finale » sur une ligne et choix « Par lot » avec ses voisins

## Métadonnées
- **ID**: TASK-498
- **US**: US-066
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-493
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. Tableau des projets : la cellule « Marge finale » (« 27,9 % · vendue 34,1 % ») ne passe plus sur trois lignes (largeur de colonne, libellé court, classes sur les jetons existants). Écran Temps : les trois choix de découpage sur une seule ligne, ou repliés ensemble en liste sous 600 px (constat bas 11 de l'audit UX). Aucun `style=`.

## Fichiers à créer ou modifier

- `templates/dashboard/_projets_tableau.html.twig`
- `assets/styles/dashboard-projets.css`
- `templates/projets/temps.html.twig`
- `assets/styles/temps.css`

## Critères de validation

- [ ] CA-3 et CA-4 couverts
- [ ] conforme à `dashboard-projets*.html` et `fiche-projet-temps*.html`
- [ ] 0 défilement horizontal à 375 px

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
