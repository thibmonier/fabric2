# TASK-449: L'accueil du directeur lit les handlers des dashboards

## Métadonnées
- **ID**: TASK-449
- **US**: US-059
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-448, TASK-433, TASK-424
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Remplacer tout calcul parallèle de l'accueil (`SyntheseProjetsHandler`, `AgregatsProjets`, facturation en retard, marge perdue) par l'appel aux handlers `ConsulterDashboardProjets`, `ConsulterFinance`, `ConsulterRessources` et `ChiffresBuHandler` avec le filtre par défaut, sans requête de plus ; supprimer le code devenu mort (règle 24). Vérifier l'accueil de l'administrateur et le masquage.

## Fichiers à créer ou modifier

- `src/Acces/Presentation/Web/AccueilController.php`
- `src/Projet/Application/Accueil/SyntheseProjetsHandler.php`
- `src/Statistiques/Application/ConsulterFinance/ConsulterFinanceHandler.php`
- `src/Statistiques/Application/ConsulterRessources/ConsulterRessourcesHandler.php`
- `tests/Integration/Parite/`

## Critères de validation

- [ ] CA-1, CA-2 et CA-4 au niveau application
- [ ] 0 calcul parallèle restant
- [ ] test de cohérence vert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
