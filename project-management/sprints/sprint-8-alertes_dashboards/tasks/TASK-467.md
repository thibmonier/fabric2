# TASK-467: Carte de confrontation sur le staffing du projet et rappel sur la fiche

## Métadonnées
- **ID**: TASK-467
- **US**: US-061
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-464, TASK-466
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`projets/staffing.html.twig` : carte au-dessus du graphique avec les trois lignes, l'écart signé en texte (« 26 j non couverts »), la date de fin résultante et les états vides ; rappel d'une ligne dans la carte de staffing de `voir.html.twig`. Conforme à `staffing-projet-confrontation*.html`.

## Fichiers à créer ou modifier

- `templates/projets/staffing.html.twig`
- `templates/projets/_staffing.html.twig`
- `templates/projets/voir.html.twig`
- `src/Projet/Presentation/Web/SousEcransProjetController.php`
- `assets/styles/staffing.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français
- [ ] clavier et lecteur d'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
