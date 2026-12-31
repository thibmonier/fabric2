# TASK-334: Jours entiers dans les alertes de l'accueil du chef de projet

## Métadonnées
- **ID**: TASK-334
- **US**: US-042
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-310
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. `x.valeur` (alertes) arrive en texte avec ses centièmes depuis `ExplicationAlerte` : l'arrondir à l'entier à l'affichage avec le filtre de la fiche (`jours_entiers`), dans `_alerte.html.twig` et la carte de l'accueil, sans toucher à la valeur de l'API ni aux seuils de règles. Vérifier toutes les règles qui affichent des jours.

## Fichiers à créer ou modifier

- `src/Projet/Domain/ExplicationAlerte.php`
- `src/Projet/Presentation/Web/ChiffresFicheExtension.php`
- `templates/alertes/_alerte.html.twig`
- `templates/accueil/chef_de_projet.html.twig`
- `tests/Unit/Projet/Domain/`

## Critères de validation

- [ ] « 99,99 j » devient « 100 j » (testé)
- [ ] valeur de l'API inchangée
- [ ] toutes les règles en jours couvertes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
