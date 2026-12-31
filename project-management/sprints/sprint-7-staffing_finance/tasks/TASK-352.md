# TASK-352: Entrée « Staffing et ressources » du menu

## Métadonnées
- **ID**: TASK-352
- **US**: US-046
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`Menu.php` (définitions : libellé, route, icône, droit requis, routes actives) : ajouter « Staffing et ressources » (`staffing`, droit `BU_VOIR_STAFFING`) après « Projets », comme `dashboard-staffing.html` ; icônes SVG inline sans `style=`. Absentes du menu du chef de projet. L'entrée « Finance » (`finance`, droit `BU_VOIR_FINANCE`) est ajoutée par la tâche de l'US-048, après cette fusion, pour que les deux lanes ne modifient pas `Menu.php` en même temps.

## Fichiers à créer ou modifier

- `src/Shared/Presentation/Web/Coque/Menu.php`
- `templates/components/Coque/Menu.html.twig`
- `tests/Unit/Shared/Presentation/Web/Coque/MenuTest.php`
- `assets/styles/coque.css`

## Critères de validation

- [ ] entrée visible pour le directeur et l'administrateur, absente pour le chef de projet (testé)
- [ ] entrée active sur l'écran
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
