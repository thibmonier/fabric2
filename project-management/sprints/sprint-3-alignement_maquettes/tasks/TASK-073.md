# TASK-073: Découper app.css en fichiers par composant

## Métadonnées
- **ID**: TASK-073
- **US**: US-027
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Un fichier par composant (`coque.css`, `carte.css`, `tableau.css`, `formulaire.css`…) importés par `app.css`, sans régression visuelle.

## Fichiers à créer ou modifier

- `assets/styles/`

## Critères de validation

- [ ] les écrans actuels sont inchangés
- [ ] aucune couleur en dur : seuls les tokens

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
