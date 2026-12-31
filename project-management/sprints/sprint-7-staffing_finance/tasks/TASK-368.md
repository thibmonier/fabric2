# TASK-368: Lecture DBAL de la finance : 12 mois, par client et par projet

## Métadonnées
- **ID**: TASK-368
- **US**: US-048
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-346, TASK-322
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. Port `FinanceLecture` (Statistiques/Domain) et `DbalFinanceLecture` : CA produit par mois sur 12 mois (formule `CaProduit` de l'ADR-009), échéancier signé facturé et à facturer par mois, produit à facturer et avance, en retard de facturation (`FacturationEnRetard`), tableau par projet (contrat, produit, facturé, reste à facturer, marge vendue, marge à terminaison, marge perdue), filtres période, client, type. Une requête par famille, sans corrélée ; `EXPLAIN` sur 100 000 lignes joint.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/FinanceLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalFinanceLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/Requetes/`
- `tests/Integration/Statistiques/FinanceLectureTest.php`

## Critères de validation

- [ ] CA-2, CA-3 et CA-4 en intégration PostgreSQL
- [ ] ≤ 6 requêtes, < 200 ms sur le jeu fictif
- [ ] filtres période, client et type testés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
