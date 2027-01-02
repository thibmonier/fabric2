# TASK-526: Lecture DBAL : reste à faire par profil et affectations par profil sur 26 semaines

## Métadonnées
- **ID**: TASK-526
- **US**: US-063
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-525, TASK-524
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. Deux requêtes sans sous-requête corrélée : dernier reste à faire par (lot, profil) du projet, et cumul hebdomadaire des affectations fermes et provisoires par `collaborateur.profil_code` jusqu'à 26 semaines ; `StaffingLecture` et `DbalStaffingLecture` étendus ; `EXPLAIN` sur 100 000 lignes joint.

## Fichiers à créer ou modifier

- `src/Projet/Domain/StaffingLecture.php`
- `src/Projet/Infrastructure/Doctrine/DbalStaffingLecture.php`
- `src/Projet/Domain/ResteAFaireRepository.php`
- `src/Projet/Infrastructure/Doctrine/DbalResteAFaireRepository.php`
- `tests/Integration/Projet/`

## Critères de validation

- [ ] CA-2, CA-3 et CA-4 en intégration PostgreSQL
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

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
