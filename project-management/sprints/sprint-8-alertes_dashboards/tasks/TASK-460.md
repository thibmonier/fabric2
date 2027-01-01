# TASK-460: Bandeau des actions de risque échues en tête du point hebdomadaire

## Métadonnées
- **ID**: TASK-460
- **US**: US-060
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-453, TASK-457
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`PointHebdo.html.twig` : bandeau « Actions de risque échues » avant la première section, une ligne par risque (libellé, action, échéance, lien vers la fiche), absent s'il n'y en a pas. Conforme à `point-hebdomadaire-risques-echus*.html`, sans régression du point existant ni de la synthèse IA.

## Fichiers à créer ou modifier

- `templates/components/PointHebdo.html.twig`
- `templates/projets/point_hebdo.html.twig`
- `src/Projet/Presentation/Web/PointHebdo.php`
- `assets/styles/point-hebdomadaire.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] scénarios du point hebdomadaire et de la synthèse inchangés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
