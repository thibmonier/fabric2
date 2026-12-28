# TASK-074: Installer Symfony UX Turbo et charger importmap partout

## Métadonnées
- **ID**: TASK-074
- **US**: US-027
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-073
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

`symfony/ux-turbo`, `symfony/ux-twig-component` explicite ; `importmap()` avec nonce dans base.html.twig ; barre de progression stylée dans notre CSS ; `data-turbo="false"` sur thème, connexion, déconnexion.

## Fichiers à créer ou modifier

- `composer.json`
- `importmap.php`
- `templates/base.html.twig`
- `assets/app.js`

## Critères de validation

- [ ] navigation sans rechargement
- [ ] aucune violation CSP

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
