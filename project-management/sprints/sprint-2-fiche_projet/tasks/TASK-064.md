# TASK-064: Marges dans les indicateurs

## Métadonnées
- **ID**: TASK-064
- **US**: US-008
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-063, TASK-051
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Marges intégrées à `IndicateursProjet` et à l'API ; écart signalé « rouge » avec libellé au-delà d'un seuil paramétré.

## Fichiers à créer ou modifier

- `src/Projet/Application/`
- `src/Projet/Presentation/Api/`

## Critères de validation

- [ ] CA-2 couvert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
