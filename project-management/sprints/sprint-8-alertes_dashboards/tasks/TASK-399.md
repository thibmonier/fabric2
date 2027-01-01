# TASK-399: Jours entiers dans la liste des projets

## Métadonnées
- **ID**: TASK-399
- **US**: US-051
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. Le reste, l'atterrissage et la dérive de la liste gardent deux décimales (« 37,99 j », « 99,99 j ») : appliquer le filtre `jours_entiers` de l'accueil dans `templates/projets/index.html.twig`, sans toucher à la valeur de l'API ni aux seuils.

## Fichiers à créer ou modifier

- `templates/projets/index.html.twig`
- `src/Projet/Presentation/Web/ChiffresFicheExtension.php`
- `src/Projet/Application/ListerProjets/ProjetListe.php`
- `tests/Unit/Projet/Presentation/`

## Critères de validation

- [ ] CA-3 couvert
- [ ] valeur de l'API inchangée
- [ ] conforme à `liste-projets*.html`

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
