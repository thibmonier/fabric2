# TASK-240: Graphique en barres empilées avec tableau de données

## Métadonnées
- **ID**: TASK-240
- **US**: US-019
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Étendre le composant `Graphique` (lignes seulement) d'un type « barres empilées » avec tableau lisible sans JavaScript ; module ECharts « barres » déjà servi par l'asset map.

## Fichiers à créer ou modifier

- `templates/components/Graphique.html.twig`
- `assets/controllers/graphique_controller.js`
- `assets/styles/graphique.css`

## Critères de validation

- [ ] tableau identique au graphique
- [ ] contraste ≥ 3:1 en clair et en sombre

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
