# TASK-155: Création du point, refus du doublon et API

## Métadonnées
- **ID**: TASK-155
- **US**: US-011
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-153, TASK-154
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Commande `EnregistrerPointHebdo` : doublon refusé avec le point existant proposé ; `GET .../points-hebdo/nouveau` et `POST .../points-hebdo` ; `ProjetVoter` (403 hors projet du CP) ; RFC 9457.

## Fichiers à créer ou modifier

- `src/Projet/Application/EnregistrerPointHebdo/`
- `src/Projet/Presentation/Api/`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-4 et CA-5 côté API

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
