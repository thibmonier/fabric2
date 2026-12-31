# TASK-349: Lecture DBAL des ressources sur l'horizon (charge, capacité, personnes)

## Métadonnées
- **ID**: TASK-349
- **US**: US-046
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-347, TASK-348
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Port `RessourcesLecture` (Statistiques/Domain) et `DbalRessourcesLecture` : par semaine sur l'horizon (4 semaines, 12 semaines, 6 mois, 12 mois), filtre par profil, en une requête par famille (affectations par nature, absences, effectif par profil), sans sous-requête corrélée ; réutilise `DbalActiviteLecture` pour l'intercontrat. `EXPLAIN` joint.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/RessourcesLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalRessourcesLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalActiviteLecture.php`
- `tests/Integration/Statistiques/RessourcesLectureTest.php`

## Critères de validation

- [ ] CA-1, CA-3 et CA-5 en intégration PostgreSQL
- [ ] ≤ 5 requêtes, < 200 ms sur le jeu fictif
- [ ] filtre profil et horizon testés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
