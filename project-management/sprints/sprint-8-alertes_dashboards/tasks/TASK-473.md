# TASK-473: Lecture DBAL des temps par semaine, personne, profil et lot

## Métadonnées
- **ID**: TASK-473
- **US**: US-062
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-472
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `TempsDetailLecture` (Domain) et `DbalTempsDetailLecture` : temps du projet sur la période avec personne, profil (`collaborateur.profil_code`) et lot, plus les affectations fermes de la même période, en deux requêtes sans corrélée ; index `temps(projet_id, jour)` si `EXPLAIN` sur 100 000 lignes en montre le besoin (migration dans la plage `2027010502`, après celle de l'US-060).

## Fichiers à créer ou modifier

- `src/Projet/Domain/TempsDetailLecture.php`
- `src/Projet/Infrastructure/Doctrine/DbalTempsDetailLecture.php`
- `src/Projet/Infrastructure/Doctrine/DbalTempsSemaineLecture.php`
- `migrations/Version2027010502*.php`
- `tests/Integration/Projet/`

## Critères de validation

- [ ] CA-1 à CA-4 en intégration PostgreSQL
- [ ] ≤ 2 requêtes, < 200 ms sur le jeu fictif
- [ ] `EXPLAIN` joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
