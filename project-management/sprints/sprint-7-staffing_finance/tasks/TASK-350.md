# TASK-350: Requête ConsulterRessources, droit du directeur et filtres

## Métadonnées
- **ID**: TASK-350
- **US**: US-046
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-349
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`ConsulterRessourcesHandler` (horizon et profil validés dans une liste fermée, horloge injectée, fraîcheur de la source), `DroitStaffingBu` (`BU_VOIR_STAFFING`, directeur et administrateur ; refus du CP, CA-4). Le « besoin non couvert » lit les besoins de l'US-047 quand ils existent, sinon « Aucun besoin déclaré ».

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ConsulterRessources/ConsulterRessourcesHandler.php`
- `src/Statistiques/Application/ConsulterRessources/Ressources.php`
- `src/Statistiques/Presentation/DroitStaffingBu.php`
- `tests/Unit/Statistiques/Application/`

## Critères de validation

- [ ] CA-1, CA-3, CA-4 et CA-5 au niveau application
- [ ] paramètres hors liste refusés (422)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
