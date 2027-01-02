# TASK-506: Behat de la marge perdue et cohérence accueil / Finance

## Métadonnées
- **ID**: TASK-506
- **US**: US-059
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-505
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Complète les quatre CA existants : pour chaque projet critique, la marge perdue de l'accueil est celle de sa ligne dans la liste de Finance ; le cumul des critiques est inférieur ou égal au total de Finance ; une échéance facturée change les deux ; coûts masqués. `CoherenceAccueilDashboardsTest` couvre la marge perdue, le test reste vert. axe-core dans les deux thèmes.

## Fichiers à créer ou modifier

- `features/accueil/coherence-dashboards.feature`
- `tests/Behat/AccueilContext.php`
- `tests/Integration/Parite/CoherenceAccueilDashboardsTest.php`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
