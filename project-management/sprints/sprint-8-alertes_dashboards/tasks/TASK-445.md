# TASK-445: Barre de filtres commune (Live Component) sur les trois dashboards

## Métadonnées
- **ID**: TASK-445
- **US**: US-058
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-441, TASK-443, TASK-436
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Live Component `FiltresDashboard` réutilisé par `/dashboard/projets`, `/staffing` et `/finance` : listes, résumé du filtre actif, lien « Réinitialiser les filtres », adresse mise à jour, état « Aucun résultat pour ce filtre » dans chaque bloc. Les filtres existants de Finance et de Staffing sont repris sans changer leurs adresses. Fichiers partagés `FinanceController` et `RessourcesController` : lane C seule.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Web/FiltresDashboardLive.php`
- `templates/components/FiltresDashboard.html.twig`
- `src/Statistiques/Presentation/Web/FinanceController.php`
- `src/Statistiques/Presentation/Web/RessourcesController.php`
- `templates/finance/index.html.twig`
- `templates/staffing/ressources.html.twig`
- `assets/styles/filtres.css`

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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
