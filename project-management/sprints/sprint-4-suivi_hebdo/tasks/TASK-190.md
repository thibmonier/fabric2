# TASK-190: Composant Graphique, contrôleur Stimulus et tableau de données

## Métadonnées
- **ID**: TASK-190
- **US**: US-022
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-186, TASK-188, TASK-189
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Composant Twig `Graphique` : tableau de données rendu côté serveur (lisible sans JavaScript), contrôleur Stimulus ECharts (module ARIA), clair par défaut même en thème sombre, option « graphiques sombres », couleurs depuis les tokens ; premier graphique : consommé du projet via `/indicateurs`.

## Fichiers à créer ou modifier

- `templates/components/Graphique.html.twig`
- `assets/controllers/graphique_controller.js`
- `assets/styles/graphique.css`
- `templates/projets/voir.html.twig`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] contraste tracé/fond ≥ 3:1

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
