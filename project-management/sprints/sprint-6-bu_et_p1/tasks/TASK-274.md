# TASK-274: Lecture DBAL des chiffres mensuels sur 6 mois

## Métadonnées
- **ID**: TASK-274
- **US**: US-020
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4,5h
- **Temps passé**: 0h
- **Depends on**: TASK-272, TASK-273
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Port `ChiffresBuLecture` (Domain) et `DbalChiffresBuLecture` : agrégats par mois sur 6 mois en une requête par famille (temps, affectations et congés, contrats, échéances), sans sous-requête corrélée (JIT de PostgreSQL, rétro du sprint 5) ; mois sans import de temps = indicateurs concernés absents. `EXPLAIN` joint à la tâche.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/ChiffresBuLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalChiffresBuLecture.php`
- `tests/Integration/Statistiques/ChiffresBuLectureTest.php`

## Critères de validation

- [ ] CA-3 et CA-5 couverts en intégration PostgreSQL
- [ ] ≤ 6 requêtes, < 200 ms sur le jeu fictif

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
