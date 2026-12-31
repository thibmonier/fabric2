# TASK-348: Formules pures : capacité, charge, taux d'occupation, personnes à traiter

## Métadonnées
- **ID**: TASK-348
- **US**: US-046
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-346
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. Domaine pur dans `Statistiques/Domain` (réutiliser `ActivitePersonneSemaine`, `TauxIntercontrat`, `Tace`, `Quantite`) : `CapaciteSemaine`, `ChargeSemaine`, `TauxOccupation`, `StatutOccupation` (libre, sous-chargé, normal, surchargé), `JoursLibresParProfil`. Tests paramétrés sur le tableau de l'ADR-012 à 100 %, valeur absente = `null`, jamais zéro, congés sans motif.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/CapaciteSemaine.php`
- `src/Statistiques/Domain/ChargeSemaine.php`
- `src/Statistiques/Domain/TauxOccupation.php`
- `src/Statistiques/Domain/StatutOccupation.php`
- `src/Statistiques/Domain/JoursLibresParProfil.php`
- `tests/Unit/Statistiques/Domain/`

## Critères de validation

- [ ] CA-2 et CA-5 couverts au niveau domaine
- [ ] formules testées à 100 %
- [ ] Infection sur `src/Statistiques/Domain` (MSI ≥ 80 %)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
