# TASK-079: Composant Coque:Menu avec icônes et entrées par rôle

## Métadonnées
- **ID**: TASK-079
- **US**: US-028
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-078
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Composant PHP `#[AsTwigComponent]` : entrées filtrées par `is_granted`, SVG inline, état actif, survol, section admin.

## Fichiers à créer ou modifier

- `src/Shared/Presentation/Web/Coque/Menu.php`
- `templates/components/Coque/Menu.html.twig`
- `assets/styles/coque.css`

## Critères de validation

- [ ] entrées conformes à la maquette par rôle

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
