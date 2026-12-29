# TASK-167: Dérive de date et confiance reprise

## Métadonnées
- **ID**: TASK-167
- **US**: US-013
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-166, TASK-154
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Dérive en jours depuis la semaine précédente, 0 si inchangé ; confiance reprise au préremplissage ; hors bornes : 422 ; projet sans jalon : champ désactivé.

## Fichiers à créer ou modifier

- `src/Projet/Domain/`
- `src/Projet/Application/`
- `src/Projet/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-1 à CA-5 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
