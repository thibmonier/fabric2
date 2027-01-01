# TASK-431: Formules pures du dashboard Projets

## Métadonnées
- **ID**: TASK-431
- **US**: US-057
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-430
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. Domaine pur dans `Statistiques/Domain` (réutiliser `Derive`, `Atterrissage`, `MargeATerminaison`, `Quantite`) : `AtterrissageTotal`, `DeriveTotale`, `RepartitionSante`, `PointMargeDerive`. Tests paramétrés sur l'ADR-012 à 100 %, valeur absente = `null`, jamais zéro.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/AtterrissageTotal.php`
- `src/Statistiques/Domain/DeriveTotale.php`
- `src/Statistiques/Domain/RepartitionSante.php`
- `src/Statistiques/Domain/PointMargeDerive.php`
- `tests/Unit/Statistiques/Domain/`

## Critères de validation

- [ ] CA-2, CA-3 et CA-7 au niveau domaine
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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
