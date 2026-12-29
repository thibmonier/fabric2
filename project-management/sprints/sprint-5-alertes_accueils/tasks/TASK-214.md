# TASK-214: Lecture des messages en échec pour l'écran Imports

## Métadonnées
- **ID**: TASK-214
- **US**: US-016
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-211
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Port de lecture de la file `failed` (Messenger `ListableReceiverInterface` en Infrastructure) : identifiant, type, projet concerné, date, motif court sans donnée personnelle.

## Fichiers à créer ou modifier

- `src/Integration/Domain/EchecsTraitement.php`
- `src/Integration/Infrastructure/Messenger/MessengerEchecsTraitement.php`
- `src/Integration/Application/ListerEchecs/`
- `config/packages/messenger.yaml`

## Critères de validation

- [ ] CA-5 : échec visible
- [ ] Deptrac vert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
