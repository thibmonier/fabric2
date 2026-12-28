# TASK-105: Contrôleur Stimulus raf-modifie et bandeau Enregistré

## Métadonnées
- **ID**: TASK-105
- **US**: US-033
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-104
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Bouton actif seulement si la valeur change ; bandeau role=status après enregistrement.

## Fichiers à créer ou modifier

- `assets/controllers/raf_modifie_controller.js`

## Critères de validation

- [ ] bouton désactivé tant que rien ne change

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
