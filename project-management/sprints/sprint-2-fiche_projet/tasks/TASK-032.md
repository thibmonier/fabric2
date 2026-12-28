# TASK-032: Résolution des identifiants dans ImporterLot

## Métadonnées
- **ID**: TASK-032
- **US**: US-004
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-031
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Une référence introuvable (collaborateur, client, projet, lot) devient une anomalie `identifiant_inconnu` non appliquée (au lieu de « valeur ») ; une correspondance enregistrée relie la ligne sans anomalie.

## Fichiers à créer ou modifier

- `src/Integration/Application/ImporterLot/`
- `src/Integration/Domain/`

## Critères de validation

- [ ] CA-1 et CA-3 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
