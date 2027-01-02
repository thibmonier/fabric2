# TASK-520: Tests de l'import CSV Everwin (estimation provisoire)

## Métadonnées
- **ID**: TASK-520
- **US**: US-071
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-519
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

CA-1 à CA-4 sur la fixture fictive ; rejeu ; refus avant écriture ; parité API ; axe-core sur l'écran Imports avec la source Everwin.

## Fichiers à créer ou modifier

- `features/integration/everwin.feature`
- `tests/Behat/ImportContext.php`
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

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
