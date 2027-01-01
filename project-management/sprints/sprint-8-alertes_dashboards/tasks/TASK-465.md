# TASK-465: Formule pure : écart staffing / reste à faire et date de fin résultante

## Métadonnées
- **ID**: TASK-465
- **US**: US-061
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-430
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `EcartStaffing` (reste à faire − affecté ferme, puis avec le provisoire) et `FinResultante` (semaine où le cumul des jours affectés atteint le reste à faire, sinon « non couvert » sans extrapolation) : tests paramétrés aux bornes (cumul exact, juste insuffisant, reste à faire nul, aucune affectation) ; règle ajoutée à l'ADR-012.

## Fichiers à créer ou modifier

- `src/Projet/Domain/EcartStaffing.php`
- `src/Projet/Domain/FinResultante.php`
- `docs/adr/ADR-012-ecrans-staffing-finance.md`
- `tests/Unit/Projet/Domain/`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-5 au niveau domaine
- [ ] formules testées à 100 %
- [ ] règle consignée dans l'ADR-012

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
