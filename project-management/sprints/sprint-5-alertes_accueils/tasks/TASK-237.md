# TASK-237: Formule TauxIntercontrat et seuils d'alerte de staffing

## Métadonnées
- **ID**: TASK-237
- **US**: US-019
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-207
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Formule du CDC §10 en domaine pur dans Statistiques (personnes facturables sans mission ÷ personnes facturables disponibles, congés déduits, non facturables exclus) ; niveau orange à 10 %, rouge à 15 % lus dans `seuil` ; tests paramétrés, 100 %.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/TauxIntercontrat.php`
- `src/Statistiques/Domain/NiveauIntercontrat.php`
- `tests/Unit/Statistiques/Domain/`

## Critères de validation

- [ ] CA-2 et CA-5 couverts
- [ ] formule testée à 100 %

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
