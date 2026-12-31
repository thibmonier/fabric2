# TASK-364: Jeu fictif : besoins déclarés sur trois projets

## Métadonnées
- **ID**: TASK-364
- **US**: US-047
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-359
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Fixtures de besoins cohérents avec la maquette de l'écran du directeur (un projet couvert, un partiellement, un non couvert), dates relatives, rechargeables.

## Fichiers à créer ou modifier

- `src/Projet/Infrastructure/Fixtures/BesoinsFixtures.php`
- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`

## Critères de validation

- [ ] trois états de couverture visibles à la démonstration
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
