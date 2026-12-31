# TASK-353: Écran « Staffing et ressources » : tuiles, filtres et graphique

## Métadonnées
- **ID**: TASK-353
- **US**: US-046
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4,5h
- **Temps passé**: 0h
- **Depends on**: TASK-345, TASK-350, TASK-352
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Route `/staffing`, contrôleur dédié sous `Statistiques/Presentation/Web`, filtres (profil, horizon) en Live Component qui mettent à jour l'adresse (CA-3), quatre `CarteKpi` (intercontrat, TACE, congés, besoins non couverts) et le graphique de charge contre capacité (composant `Graphique`, série ferme et provisoire, trait de capacité, écart au-dessus de la barre), tableau de données lisible sans JavaScript. Écrans conformes à `dashboard-staffing*.html`.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Web/StaffingBuController.php`
- `src/Statistiques/Presentation/Web/FiltresRessources.php`
- `templates/staffing/index.html.twig`
- `templates/components/FiltresRessources.html.twig`
- `assets/styles/staffing-bu.css`
- `assets/controllers/graphique_options.js`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français
- [ ] filtres conservés dans l'adresse

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
