# TASK-238: Requête ActiviteQuatreSemaines

## Métadonnées
- **ID**: TASK-238
- **US**: US-019
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-237
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Par semaine : jours ferme, provisoire, congés, sans mission, taux et niveau, calculés en DBAL sur `affectation`, `absence` et `collaborateur` (`shortcut:` documenté : pas de table `fait_quotidien_personne` tant que la requête reste sous 200 ms) ; aucun motif d'absence. Handler de Statistiques, réservé au directeur.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ActiviteQuatreSemaines/`
- `src/Statistiques/Domain/ActiviteLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalActiviteLecture.php`
- `tests/Integration/Statistiques/`

## Critères de validation

- [ ] CA-1, CA-4 et CA-5 couverts en intégration PostgreSQL
- [ ] < 200 ms sur le jeu fictif

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
