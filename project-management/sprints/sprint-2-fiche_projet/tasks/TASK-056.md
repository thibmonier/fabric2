# TASK-056: Saisir le reste à faire

## Métadonnées
- **ID**: TASK-056
- **US**: US-007
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-051
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Commande `SaisirResteAFaire` : valeur historisée (auteur, date), 422 si négative ou non numérique, `ProjetVoter` sur le projet du lot ; événement `ResteAFaireSaisi` → recalcul des faits par le worker.

## Fichiers à créer ou modifier

- `src/Projet/Application/`
- `src/Statistiques/Application/`

## Critères de validation

- [ ] CA-1, CA-4 et CA-5 couverts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
