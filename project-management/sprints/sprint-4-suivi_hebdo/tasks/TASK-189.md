# TASK-189: ECharts servi par AssetMapper sans CDN

## Métadonnées
- **ID**: TASK-189
- **US**: US-022
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Module ECharts allégé (ligne, barres, ARIA) via `importmap:require`, vérifié sous la CSP `script-src 'self'` avec nonce ; aucun `style=` injecté.

## Fichiers à créer ou modifier

- `importmap.php`
- `assets/vendor/`
- `config/packages/`

## Critères de validation

- [ ] 0 violation CSP
- [ ] aucun CDN

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
