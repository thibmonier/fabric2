# TASK-325: Lecture du prévu du mois et des personnes sans mission

## Métadonnées
- **ID**: TASK-325
- **US**: US-044
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-322
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. Étendre `ChiffresBuLecture` : montant des échéances prévues du mois courant (statuts `prevue`, `a_facturer`, `facturee`, `encaissee` par `date_prevue`) pour le « prévu au mois » et le pourcentage « à date » = facturé ÷ prévu ; nombre de personnes facturables sans affectation sur la semaine courante (même règle que `TauxIntercontrat`, réutilisée). Sans échéance prévue ou sans effectif : valeur absente, jamais zéro. Aucune requête corrélée.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/ChiffresBuLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalChiffresBuLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/Requetes/`
- `src/Statistiques/Domain/TauxIntercontrat.php`
- `tests/Integration/Statistiques/ChiffresBuLectureTest.php`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-4 au niveau lecture
- [ ] pas de requête corrélée
- [ ] `EXPLAIN` joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
