# TASK-461: Jeu fictif : risques sur trois projets dont une action échue

## Métadonnées
- **ID**: TASK-461
- **US**: US-060
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-454
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Fixtures de risques : un projet à trois risques, un avec une action échue depuis 3 jours, un sans risque ; dates relatives, rechargeables ; vérifier l'effet sur les points hebdomadaires de Camille (leçon de l'US-042).

## Fichiers à créer ou modifier

- `src/Projet/Infrastructure/Fixtures/RisquesFixtures.php`
- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`

## Critères de validation

- [ ] trois états visibles à la démonstration
- [ ] rechargeable sans doublon
- [ ] scénarios du point hebdomadaire verts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
