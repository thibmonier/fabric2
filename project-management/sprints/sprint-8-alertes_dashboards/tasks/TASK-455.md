# TASK-455: Domaine Risque, plafond de trois et action échue

## Métadonnées
- **ID**: TASK-455
- **US**: US-060
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-454
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `Risque` (libellé, gravité, action, responsable, échéance obligatoires, message par champ via `ChampsInvalides`), `RisqueRepository` (port), règle pure `ActionEchue` (échéance < jour, horloge injectée), plafond de trois risques ouverts par projet vérifié dans la même transaction que l'insertion (verrou sur le projet via `DbalTransactionProjet`, commentaire `shortcut:` si limite assumée).

## Fichiers à créer ou modifier

- `src/Projet/Domain/Risque.php`
- `src/Projet/Domain/GraviteRisque.php`
- `src/Projet/Domain/RisqueRepository.php`
- `src/Projet/Domain/RisqueEchu.php`
- `src/Projet/Infrastructure/Doctrine/DbalRisqueRepository.php`
- `src/Projet/Infrastructure/Doctrine/DbalTransactionProjet.php`
- `tests/Unit/Projet/Domain/`

## Critères de validation

- [ ] CA-2, CA-3 et CA-4 au niveau domaine
- [ ] plafond tenu sous deux déclarations simultanées (testé)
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
