# TASK-541: Lecture DBAL des écarts et handler ConsulterEcartsSources

## Métadonnées
- **ID**: TASK-541
- **US**: US-069
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-540
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `EcartsSourcesLecture` (Domain) et `DbalEcartsSourcesLecture` : une requête par famille d'écart sur 8 semaines, sans sous-requête corrélée ; `ConsulterEcartsSourcesHandler` (filtres projet et semaine dans une liste fermée, noms par `NomsCollaborateurs`, dates des sources) ; droit `INTEGRATION_ECARTS` (directeur et administrateur). `EXPLAIN` sur 100 000 lignes joint.

## Fichiers à créer ou modifier

- `src/Integration/Domain/EcartsSourcesLecture.php`
- `src/Integration/Infrastructure/Doctrine/DbalEcartsSourcesLecture.php`
- `src/Integration/Application/ConsulterEcartsSources/ConsulterEcartsSourcesHandler.php`
- `src/Acces/Infrastructure/Security/`
- `tests/Integration/Integration/`

## Critères de validation

- [ ] CA-1, CA-2, CA-4, CA-5 et CA-6 en intégration PostgreSQL
- [ ] ≤ 3 requêtes, < 200 ms sur le jeu fictif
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
