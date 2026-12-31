# TASK-336: Jeu fictif : aucun point de la semaine pour les 3 projets de Camille

## Métadonnées
- **ID**: TASK-336
- **US**: US-042
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`PointsHebdoFixtures` pose aujourd'hui le point de la semaine courante pour les projets de Camille ; ne plus le poser pour ses trois projets (garder la semaine précédente et la tendance), de façon rechargeable et à dates relatives. Vérifier les effets sur les accueils (« à remplir »), les alertes de point manquant et les scénarios Behat qui s'appuient sur le jeu ; le projet d'un autre responsable garde son point pour la démonstration de l'état « fait ».

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Fixtures/PointsHebdoFixtures.php`
- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `tests/Integration/Integration/JeuFictifTest.php`
- `features/accueil/`

## Critères de validation

- [ ] le formulaire est vide pour les 3 projets de Camille après rechargement
- [ ] scénarios existants verts ou adaptés
- [ ] rechargeable sans doublon

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
