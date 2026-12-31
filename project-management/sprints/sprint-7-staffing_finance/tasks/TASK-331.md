# TASK-331: Ligne « Marge à terminaison » : montant puis pourcentage

## Métadonnées
- **ID**: TASK-331
- **US**: US-045
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-330, TASK-310
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`FicheIndicateurs.html.twig` / carte « Calcul de la marge » : « 57 200 € · 27,9 % » au format de la fiche (`euros`, `pourcentage`, espace insécable), « Non disponible » sinon ; retirer l'écart admis de `US-040`. Comparaison à `fiche-projet*.html` jointe.

## Fichiers à créer ou modifier

- `templates/components/FicheIndicateurs.html.twig`
- `templates/projets/_indicateurs.html.twig`
- `src/Projet/Presentation/Web/ChiffresFicheExtension.php`
- `project-management/backlog/user-stories/US-040-fiche-projet-maquette.md`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et marge masquée
- [ ] rapport de comparaison joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
