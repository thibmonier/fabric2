# TASK-433: Requête ConsulterDashboardProjets, droit du directeur et masquage des coûts

## Métadonnées
- **ID**: TASK-433
- **US**: US-057
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-432
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `ConsulterDashboardProjetsHandler` (tri dans une liste fermée, horloge injectée, fraîcheur), attribut `BU_VOIR_PROJETS` dans `BuVoter` (directeur et administrateur ; refus du chef de projet, CA-6), marge et marge finale absentes quand les coûts sont masqués (`MasquageCouts`) : ni valeur, ni total, ni tri, ni point du nuage (leçon de l'audit de sécurité du sprint 7 : vérifier l'écran ET l'API).

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ConsulterDashboardProjets/ConsulterDashboardProjetsHandler.php`
- `src/Statistiques/Application/ConsulterDashboardProjets/DashboardProjets.php`
- `src/Statistiques/Presentation/DroitProjetsBu.php`
- `src/Acces/Infrastructure/Security/BuVoter.php`
- `src/Shared/Application/MasquageCouts.php`
- `tests/Unit/Statistiques/Application/`

## Critères de validation

- [ ] CA-1, CA-5, CA-6 et CA-7 au niveau application
- [ ] aucune marge déductible quand les coûts sont masqués (testé sur totaux, tri et nuage)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
