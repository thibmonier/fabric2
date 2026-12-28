# TASK-040: Import concurrent et échec en cours de paquet

## Métadonnées
- **ID**: TASK-040
- **US**: US-005
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-039
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Un second import pour une source déjà en cours est refusé (409) ; une erreur en cours de paquet annule le paquet et passe l'import « rejeté » sans ligne partielle (lève le `shortcut:` non-UTF-8 de US-002).

## Fichiers à créer ou modifier

- `src/Integration/Application/`
- `src/Integration/Presentation/`

## Critères de validation

- [ ] CA-4 et CA-5 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
