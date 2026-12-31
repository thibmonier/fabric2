# TASK-319: Tests de caractérisation des chiffres de la BU avant refactorisation

## Métadonnées
- **ID**: TASK-319
- **US**: US-049
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Écrire d'abord, sans toucher au code : un test de caractérisation par indicateur sur `ChiffresBuHandler` (valeurs, niveaux face à la cible, tendance, état « non disponible », coûts masqués) et sur `GET /api/v1/bu/chiffres`, à partir du jeu fictif. Ils doivent passer sur le code actuel et servent de filet à toute la story.

## Fichiers à créer ou modifier

- `tests/Unit/Statistiques/Application/ChiffresBu/ChiffresBuCaracterisationTest.php`
- `tests/Integration/Statistiques/ChiffresBuApiCaracterisationTest.php`

## Critères de validation

- [ ] verts sur le code actuel
- [ ] un cas par indicateur et par état
- [ ] aucun fichier de `src/` modifié

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
