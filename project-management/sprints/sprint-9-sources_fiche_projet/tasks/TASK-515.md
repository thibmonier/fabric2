# TASK-515: Tests de l'import CSV Float : unitaires, Behat, rejeu, parité API

## Métadonnées
- **ID**: TASK-515
- **US**: US-067
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-514
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

CA-1 à CA-7 sur les fixtures fictives ; rejeu sans doublon ; refus avant écriture ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; aucun appel réseau ; journaux sans nom ni note ; axe-core sur l'écran Imports dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/integration/float-people.feature`
- `tests/Behat/ImportContext.php`
- `tests/Integration/Parite/ImportFloatPeopleParite.php`
- `tests/Unit/Integration/`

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
