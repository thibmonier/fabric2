# TASK-010: Page de choix du profil, coque base.html.twig et accueils CP/DP

## Métadonnées
- **ID**: TASK-010
- **US**: US-001
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-008
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Page de choix du profil, `base.html.twig` (navigation, nom de la personne connectée, zone d'annonces ARIA, tokens issus de `design/theme.css`), accueils CP et DP minimaux et distincts. Clavier, libellés, français.

## Fichiers à créer ou modifier

- `templates/base.html.twig`
- `templates/acces/connexion.html.twig`
- `templates/accueil/`
- `assets/styles/theme.css`
- `src/Acces/Presentation/Web/`

## Critères de validation

- [ ] CA-1 et CA-2 à l'écran
- [ ] axe-core sans erreur sur la coque

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
