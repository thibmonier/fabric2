# TASK-415: Domaine : accuser, reporter, lever le report

## Métadonnées
- **ID**: TASK-415
- **US**: US-054
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-414
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `Alerte` porte l'accusé et le report (`accuser(par, le)`, `reporter(jusqua, niveauCourant, maintenant)`, `report` actif tant que `maintenant < jusqua` ET `niveau ≤ niveau_au_report`) ; bornes : date future, ≤ 30 jours ; `AlerteRepository` gagne `accuser`, `reporter`, `leverReport`. `EvaluerReglesProjetHandler` lève le report quand `actualiser` fait monter le niveau (CA-4). Tests paramétrés sur les bornes.

## Fichiers à créer ou modifier

- `src/Projet/Domain/Alerte.php`
- `src/Projet/Domain/AlerteRepository.php`
- `src/Projet/Domain/ReportAlerte.php`
- `src/Projet/Domain/NiveauAlerte.php`
- `src/Projet/Application/EvaluerRegles/EvaluerReglesProjetHandler.php`
- `src/Projet/Infrastructure/Doctrine/DbalAlerteRepository.php`
- `tests/Unit/Projet/Domain/`

## Critères de validation

- [ ] CA-3 et CA-4 au niveau domaine
- [ ] bornes 0, 1 et 30 jours testées
- [ ] Infection sur `src/Projet/Domain` (MSI ≥ 80 %)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
