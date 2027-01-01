# TASK-448: Inventaire des chiffres de l'accueil et test de cohérence écrit d'abord

## Métadonnées
- **ID**: TASK-448
- **US**: US-059
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-430
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Lister chaque chiffre de l'accueil du directeur (décisions, marge perdue, intercontrat, facturation en retard, tuiles de la BU, activité à 4 semaines) et le dashboard qui le porte ; écrire d'abord, rouge, `CoherenceAccueilDashboardsTest` qui compare valeur et unité sur le jeu fictif, coûts visibles puis masqués. Le tableau complète l'ADR-012.

## Fichiers à créer ou modifier

- `tests/Integration/Parite/CoherenceAccueilDashboardsTest.php`
- `docs/adr/ADR-012-ecrans-staffing-finance.md`
- `src/Acces/Presentation/Web/AccueilController.php`

## Critères de validation

- [ ] test rouge sur le code actuel
- [ ] tout chiffre de l'accueil rattaché à un dashboard
- [ ] tableau dans l'ADR-012

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
