# TASK-481: Tableau « maquette → livré / écart admis » dans chaque fiche d'écran (action 2 de la rétro du sprint 8)

## Métadonnées
- **ID**: TASK-481
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Ajouter au modèle de fiche (`project-management/templates/user-story.md` et au générateur de fiches) la section « Comparaison à la maquette » sous forme de tableau : élément de la maquette, livré, écart admis avec sa raison. `Tools/verifier-tableau-maquette.php` échoue si une fiche d'écran (story qui touche `templates/`) n'a pas le tableau ou a une ligne vide ; `Tools/fusionner-lane.sh` l'appelle en porte de fin de lane, après la porte de comparaison. Le tableau liste aussi les écrans de la maquette qui n'ont pas été livrés (cause racine de l'écart de la confrontation par profil au sprint 8).

## Fichiers à créer ou modifier

- `project-management/templates/user-story.md`
- `Tools/verifier-tableau-maquette.php`
- `Tools/fusionner-lane.sh`
- `Tools/tests/verifier-tableau-maquette.test.sh`
- `project-management/definition-of-done.md`

## Critères de validation

- [ ] 100 % des stories d'écran du sprint avec le tableau
- [ ] fiche d'écran sans tableau refusée à la fusion (testé)
- [ ] règle consignée dans la DoD

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
