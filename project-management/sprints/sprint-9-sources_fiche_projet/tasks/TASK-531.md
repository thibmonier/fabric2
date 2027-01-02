# TASK-531: Behat de la saisie par profil et de la confrontation par profil, parité API

## Métadonnées
- **ID**: TASK-531
- **US**: US-063
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-528, TASK-530, TASK-529
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

CA-1 à CA-7 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; horloge figée ; axe-core dans les deux thèmes ; le reste à faire saisi par profil change l'écart affiché ; `tests/Integration/Parite` compare graphique, tableau et API.

## Fichiers à créer ou modifier

- `features/projet/confrontation-par-profil.feature`
- `tests/Behat/StaffingContext.php`
- `tests/Integration/Parite/ConfrontationParProfilParite.php`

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
