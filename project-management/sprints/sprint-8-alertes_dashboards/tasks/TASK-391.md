# TASK-391: Libellés d'intercontrat alignés avec leur fenêtre

## Métadonnées
- **ID**: TASK-391
- **US**: US-053
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Audit UX du sprint 7, constat 6. Trois libellés qui nomment leur fenêtre : tuile de la BU « Intercontrat, semaine en cours » (`Intercontrat::libelle`), accueil « … semaine la plus exposée (Sxx) », `/staffing` « … moyenne 4 semaines » ; note de chaque tuile rappelant sa définition et renvoyant à l'ADR-009. Le rapprochement des chiffres eux-mêmes relève de l'US-059.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ChiffresBu/Indicateurs/Intercontrat.php`
- `templates/accueil/_kpi_intercontrat.html.twig`
- `templates/staffing/ressources.html.twig`
- `tests/Unit/Statistiques/Application/ChiffresBu/`

## Critères de validation

- [ ] CA-4 couvert
- [ ] libellés testés
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
