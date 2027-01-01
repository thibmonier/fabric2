# TASK-435: Section « Dashboards » du menu du directeur

## Métadonnées
- **ID**: TASK-435
- **US**: US-057
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-402
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`Menu.php` : créer une section « Dashboards » (décision du PO : dashboards isolés des listes) qui regroupe « Dashboard projets » (route `dashboard_projets`, droit `BU_VOIR_PROJETS`), « Staffing et ressources » et « Finance », distincte de la liste « Projets » ; section absente du menu du chef de projet (testé). Fichier partagé : à fusionner après la lane A (TASK de menu de l'US-051).

## Fichiers à créer ou modifier

- `src/Shared/Presentation/Web/Coque/Menu.php`
- `templates/components/Coque/Menu.html.twig`
- `tests/Unit/Shared/Presentation/Web/Coque/MenuTest.php`
- `assets/styles/coque.css`

## Critères de validation

- [ ] entrée visible pour le directeur et l'administrateur, absente pour le chef de projet (testé)
- [ ] entrée active sur l'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
