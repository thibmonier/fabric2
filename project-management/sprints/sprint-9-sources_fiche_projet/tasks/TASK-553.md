# TASK-553: Behat de la préparation, parité API et garde « aucun appel réel »

## Métadonnées
- **ID**: TASK-553
- **US**: US-070
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-552
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

CA-1 à CA-7 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; adaptateur simulé seul ; test d'architecture qui échoue si un client HTTP réel est utilisable en test ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/projet/preparation-point.feature`
- `tests/Behat/PreparationPointContext.php`
- `tests/Architecture/AucunAppelIaReelTest.php`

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
