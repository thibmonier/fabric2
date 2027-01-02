# TASK-544: Behat des écarts entre sources et parité écran/API

## Métadonnées
- **ID**: TASK-544
- **US**: US-069
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-542, TASK-543
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

CA-1 à CA-6 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; horloge figée ; les jours non saisis égalent ceux du détail des temps ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/integration/ecarts-sources.feature`
- `tests/Behat/EcartsSourcesContext.php`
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
