# TASK-241: Carte Staffing et ressources et KPI Intercontrat

## Métadonnées
- **ID**: TASK-241
- **US**: US-019
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-236, TASK-239, TASK-240, TASK-232
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Composant `ActiviteQuatreSemaines` dans la carte « Staffing et ressources » (barres ferme / provisoire / congés / sans mission et taux, semaine orange ou rouge signalée par un libellé) et KPI « Intercontrat » ; sous-titre de la maquette.

## Fichiers à créer ou modifier

- `templates/accueil/directeur.html.twig`
- `templates/components/ActiviteQuatreSemaines.html.twig`
- `assets/styles/staffing.css`
- `assets/styles/accueil.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] tableau au clavier et au lecteur d'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
