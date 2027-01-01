# TASK-436: Dashboard Projets : tuiles, graphique de dérive et tableau des projets actifs

## Métadonnées
- **ID**: TASK-436
- **US**: US-057
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4,5h
- **Temps passé**: 0h
- **Depends on**: TASK-429, TASK-433, TASK-435
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Route `/dashboard/projets`, contrôleur dédié sous `Statistiques/Presentation/Web`, trois tuiles (projets par santé, atterrissage total face au vendu, marge à terminaison face à la marge vendue) et le graphique de dérive en barres horizontales (composant `Graphique`, seuil de 10 %, libellé accessible par barre), tableau des projets actifs triable (`ColonneTri`, statut jamais par la couleur seule). Conforme à `dashboard-projets*.html`.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Web/DashboardProjetsController.php`
- `src/Statistiques/Presentation/Web/DashboardProjetsVue.php`
- `templates/dashboard/projets.html.twig`
- `templates/dashboard/_projets_tableau.html.twig`
- `assets/styles/dashboard-projets.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français
- [ ] tableau lisible à 375 px

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
