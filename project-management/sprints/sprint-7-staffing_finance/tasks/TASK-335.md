# TASK-335: Lien « Point hebdomadaire » du menu vers le point à faire

## Métadonnées
- **ID**: TASK-335
- **US**: US-042
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. `Menu` (Coque) envoie l'entrée « Point hebdomadaire » vers `projets` quand aucun projet n'est en contexte. Réponse par défaut : vers `projet_point_hebdo` du premier projet du chef de projet dont le point de la semaine est à faire (même source que `aFaire.pointsARemplir` de l'accueil) ; sinon vers la liste de ses points (`ListerPointsHebdo`) ; jamais vers la liste des projets. Pas de requête de plus sur les écrans sans menu complet.

## Fichiers à créer ou modifier

- `src/Shared/Presentation/Web/Coque/Menu.php`
- `templates/components/Coque/Menu.html.twig`
- `src/Projet/Application/ListerPointsHebdo/`
- `src/Projet/Presentation/Web/ProjetsController.php`
- `tests/Unit/Shared/Presentation/Web/Coque/MenuTest.php`

## Critères de validation

- [ ] CA-2 et CA-3 testés
- [ ] entrée active sur les écrans du point
- [ ] aucun lien vers la liste des projets

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
