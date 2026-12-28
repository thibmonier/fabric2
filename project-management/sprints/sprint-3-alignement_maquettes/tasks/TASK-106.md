# TASK-106: Rafraîchir les KPI de la fiche après saisie

## Métadonnées
- **ID**: TASK-106
- **US**: US-033
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-104
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Événement Live émis après l'enregistrement, les cartes KPI se mettent à jour sans rechargement.

## Fichiers à créer ou modifier

- `templates/projets/voir.html.twig`

## Critères de validation

- [ ] KPI à jour sans rechargement

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
