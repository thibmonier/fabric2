# TASK-093: ListerProjets enrichi des indicateurs

## Métadonnées
- **ID**: TASK-093
- **US**: US-031
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-092
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Vendu, reste, atterrissage, dérive et marge finale par projet, via `IndicateursProjetHandler` ; masquage respecté ; mêmes données pour l'API.

## Fichiers à créer ou modifier

- `src/Projet/Application/`
- `src/Projet/Presentation/Api/`

## Critères de validation

- [ ] tests unitaires et d'intégration verts
- [ ] aucune requête N+1 au-delà de 12 projets

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
