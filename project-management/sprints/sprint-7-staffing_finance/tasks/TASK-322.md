# TASK-322: Raccourcir `DbalChiffresBuLecture::chiffres` et séparer les requêtes

## Métadonnées
- **ID**: TASK-322
- **US**: US-049
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-320
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`chiffres` fait 29 lignes et la classe 188 : extraire une classe de requêtes par famille (`RequetesTemps`, `RequetesAffectations`, `RequetesContrats`, `RequetesEcheances`) et garder `chiffres` à moins de 20 lignes. Même SQL, mêmes résultats : `EXPLAIN` avant et après dans la tâche, aucune requête ajoutée.

## Fichiers à créer ou modifier

- `src/Statistiques/Infrastructure/Doctrine/DbalChiffresBuLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/Requetes/`
- `tests/Integration/Statistiques/ChiffresBuLectureTest.php`

## Critères de validation

- [ ] méthodes ≤ 20 lignes, classes ≤ 200 lignes
- [ ] test d'intégration `ChiffresBuLectureTest` inchangé et vert
- [ ] même nombre de requêtes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
