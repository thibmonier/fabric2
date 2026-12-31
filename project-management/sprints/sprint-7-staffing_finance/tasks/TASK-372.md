# TASK-372: Écran « Finance » : tuiles, filtres et graphiques sur 12 mois

## Métadonnées
- **ID**: TASK-372
- **US**: US-048
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4,5h
- **Temps passé**: 0h
- **Depends on**: TASK-367, TASK-369, TASK-371
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Route `/finance`, contrôleur, filtres (période, client, type) en Live Component, cinq `CarteKpi` (CA produit, marge à terminaison, carnet, produit à facturer, en retard de facturation), graphique du CA produit avec la cible, graphique de l'échéancier facturé et à facturer, tableaux de données sans JavaScript. Conforme à `dashboard-finance*.html`.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Web/FinanceController.php`
- `src/Statistiques/Presentation/Web/FiltresFinance.php`
- `templates/finance/index.html.twig`
- `templates/components/FiltresFinance.html.twig`
- `assets/styles/finance.css`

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
