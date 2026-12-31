# TASK-323: Non-régression Behat des chiffres de la BU et mutation

## Métadonnées
- **ID**: TASK-323
- **US**: US-049
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-321, TASK-322
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Relancer `features/accueil/chiffres-bu.feature` et la parité écran/API ; Infection sur `src/Statistiques/Application/ChiffresBu` (MSI ≥ 80 %).

## Fichiers à créer ou modifier

- `features/accueil/chiffres-bu.feature`
- `tests/Behat/ChiffresBuContext.php`
- `tests/Integration/Parite/`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
