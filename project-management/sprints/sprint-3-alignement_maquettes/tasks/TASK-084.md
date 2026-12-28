# TASK-084: Menu utilisateur (Mon compte, Se déconnecter)

## Métadonnées
- **ID**: TASK-084
- **US**: US-029
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-083, TASK-071
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`<details>` + contrôleur Stimulus `menu-utilisateur` (Échap, retour du focus) ; déconnexion en POST avec le CSRF existant.

## Fichiers à créer ou modifier

- `assets/controllers/menu_utilisateur_controller.js`
- `templates/components/Coque/Entete.html.twig`

## Critères de validation

- [ ] utilisable au clavier

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
