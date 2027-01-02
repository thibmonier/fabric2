# TASK-496: « Filtre ignoré » : libellés des valeurs au lieu des codes

## Métadonnées
- **ID**: TASK-496
- **US**: US-066
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. Le message « Filtre ignoré » du dashboard Projets (et des deux autres dashboards) cite `a_surveiller` et `sous_controle` : afficher les libellés du référentiel (« À surveiller », « Sous contrôle »), ceux de la liste fermée de `FiltresDashboard`. Aucun changement de l'API (422 inchangé).

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/FiltresDashboard.php`
- `src/Statistiques/Presentation/Web/DashboardProjetsVue.php`
- `templates/components/FiltresDashboard.html.twig`
- `tests/Unit/Statistiques/`

## Critères de validation

- [ ] CA-1 couvert
- [ ] texte en français
- [ ] API inchangée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
