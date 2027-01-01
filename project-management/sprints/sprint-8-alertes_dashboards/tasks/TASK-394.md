# TASK-394: Finance : « Aucune donnée à afficher » pour l'administrateur et jeu fictif à plus de 4 clients

## Métadonnées
- **ID**: TASK-394
- **US**: US-053
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. L'administrateur (coûts masqués) doit voir l'état `dashboard-finance-aucune-donnee*.html` quand la période est vide (aujourd'hui il ne le voit jamais). Fixtures : porter le jeu fictif à six clients pour que « Poids des clients » ne dise pas « 4 clients font 100 % » ; rechargeable, dates relatives, aucun scénario Behat cassé.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Web/FinanceVue.php`
- `templates/finance/index.html.twig`
- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `fixtures/csv/`
- `tests/Integration/Integration/JeuFictifTest.php`

## Critères de validation

- [ ] CA-6 couvert
- [ ] rechargeable sans doublon
- [ ] scénarios existants verts ou adaptés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
