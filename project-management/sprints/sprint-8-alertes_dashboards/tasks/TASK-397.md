# TASK-397: Chiffres de la BU le 1er du mois : dernier mois avec des temps

## Métadonnées
- **ID**: TASK-397
- **US**: US-051
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord (horloge figée au 01/01). Quand le mois courant n'a aucun temps, `ChiffresBuHandler` présente le dernier mois qui en a, avec la mention « Chiffres de décembre : aucun temps saisi en janvier » et le champ `repli` dans l'API ; les tuiles gardent leurs cibles. Valeur absente si aucun mois n'a de temps. Aucune requête de plus par le cas courant.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ChiffresBu/ChiffresBuHandler.php`
- `src/Statistiques/Domain/ChiffresBuLecture.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalChiffresBuLecture.php`
- `src/Statistiques/Presentation/Api/ChiffresBuApi.php`
- `templates/components/ChiffresBu.html.twig`
- `docs/openapi.json`
- `tests/Unit/Statistiques/Application/ChiffresBu/`

## Critères de validation

- [ ] CA-1 couvert écran et API
- [ ] OpenAPI exporté
- [ ] mention en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
