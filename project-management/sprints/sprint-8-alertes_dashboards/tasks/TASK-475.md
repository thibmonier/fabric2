# TASK-475: Sous-écran « Temps » de la fiche projet

## Métadonnées
- **ID**: TASK-475
- **US**: US-062
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-471, TASK-474
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Route `/projets/{id}/temps` dans `SousEcransProjetController` (fil d'Ariane comme les autres sous-écrans), choix du découpage et de la période par Live Component avec l'adresse mise à jour, tableau lisible sans JavaScript (`Tableau`, zone défilante atteignable au clavier), signalement en texte, lien depuis la fiche. Conforme à `temps-projet*.html`.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/SousEcransProjetController.php`
- `templates/projets/temps.html.twig`
- `templates/projets/_temps_tableau.html.twig`
- `src/Projet/Presentation/Web/DetailTempsLive.php`
- `templates/projets/voir.html.twig`
- `assets/styles/temps.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français
- [ ] tableau atteignable au clavier à 375 px

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
