# TASK-437: Composant Graphique : type « nuage » pour la marge selon la dérive

## Métadonnées
- **ID**: TASK-437
- **US**: US-057
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4,5h
- **Temps passé**: 0h
- **Depends on**: TASK-436, TASK-378
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Ajouter le type `nuage` (abscisse = dérive, ordonnée = marge, un point par projet, libellé au survol et au focus, zone de seuils) à `Graphique.html.twig` et `graphique_options.js` ; tableau de données équivalent ; couleurs par jetons `--chart-*`, clair et sombre ; test JS dans `tests/Js`. Brancher le nuage sur le dashboard, absent quand les coûts sont masqués. Conforme à la maquette.

## Fichiers à créer ou modifier

- `templates/components/Graphique.html.twig`
- `assets/controllers/graphique_options.js`
- `assets/controllers/graphique_controller.js`
- `tests/Js/`
- `templates/dashboard/projets.html.twig`
- `assets/styles/graphique.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] tableau de données équivalent lisible sans JavaScript
- [ ] axe-core sans violation

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
