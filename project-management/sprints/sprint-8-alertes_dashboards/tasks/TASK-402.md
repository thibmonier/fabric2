# TASK-402: Entrée « Staffing » sans projet consulté vers le premier projet du chef de projet

## Métadonnées
- **ID**: TASK-402
- **US**: US-051
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-378
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `Menu::projetDe` renvoie `projets` quand aucun projet n'a été consulté : pour « Staffing » comme pour « Fiche projet », ouvrir le premier projet du périmètre du chef de projet (même règle que « Point hebdomadaire ») ; la liste des projets seulement quand le périmètre est vide. Aucune requête de plus hors menu complet. Fichier partagé avec la lane C (entrée du dashboard Projets) : fusionner cette tâche avant TASK de menu de l'US-057.

## Fichiers à créer ou modifier

- `src/Shared/Presentation/Web/Coque/Menu.php`
- `templates/components/Coque/Menu.html.twig`
- `tests/Unit/Shared/Presentation/Web/Coque/MenuTest.php`

## Critères de validation

- [ ] CA-6 couvert
- [ ] entrée active sur les écrans du projet
- [ ] aucune requête de plus hors menu complet

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
