# TASK-537: Behat de la dernière valeur connue et parité API

## Métadonnées
- **ID**: TASK-537
- **US**: US-068
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-535, TASK-536
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

CA-1 à CA-6 ; import réussi puis import en échec : les écrans gardent les valeurs et affichent l'avertissement ; retour à la normale ; aucun appel réseau réel ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/integration/derniere-valeur-connue.feature`
- `tests/Behat/FraicheurContext.php`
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
