# TASK-148: Requête Staffing8Semaines et API

## Métadonnées
- **ID**: TASK-148
- **US**: US-010
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-146
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Jours par semaine, par personne et par profil, semaines vides signalées, absences ; `GET /api/v1/projets/{id}/staffing?semaines=8` ; voters et RFC 9457.

## Fichiers à créer ou modifier

- `src/Staffing/Application/`
- `src/Staffing/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-1, CA-3 et CA-5 côté API

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
