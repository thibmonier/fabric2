# TASK-504: Finance : liste des projets sous leur marge vendue (lecture, handler, API)

## Métadonnées
- **ID**: TASK-504
- **US**: US-059
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-503
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `ConsulterFinanceHandler` renvoie la liste triée par montant perdu décroissant (projet, marges, écart, montant), lue dans la même requête DBAL que les totaux (pas de requête de plus ni de sous-requête corrélée) ; absente quand les coûts sont masqués ; `GET /api/v1/bu/finance` expose `projetsSousMarge`, mêmes handler et voter que l'écran ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ConsulterFinance/Finance.php`
- `src/Statistiques/Application/ConsulterFinance/LigneFinance.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalFinanceLecture.php`
- `src/Statistiques/Presentation/Api/FinanceApi.php`
- `docs/openapi.json`
- `tests/Integration/Statistiques/`

## Critères de validation

- [ ] CA-1 et CA-3 en intégration PostgreSQL
- [ ] coûts masqués absents de l'écran ET de l'API (testé)
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
