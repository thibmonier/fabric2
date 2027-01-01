# TASK-417: Lectures : alertes reportées masquées, onglet « Reportées », accusées après les autres

## Métadonnées
- **ID**: TASK-417
- **US**: US-054
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-415
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `ouvertes`, `compterOuvertes` et `AlertesPrioritaires` (accueil) excluent les alertes reportées actives (`reportee_jusqu_au > :maintenant` ET niveau inchangé) avec l'horloge injectée ; `FiltreAlertes` gagne `reportees` ; tri : non accusées avant accusées à gravité égale. Une requête, pas de sous-requête corrélée, `EXPLAIN` joint.

## Fichiers à créer ou modifier

- `src/Projet/Infrastructure/Doctrine/DbalAlerteRepository.php`
- `src/Projet/Domain/FiltreAlertes.php`
- `src/Projet/Domain/AlerteVue.php`
- `src/Projet/Application/Alertes/ListerAlertesHandler.php`
- `src/Projet/Application/Alertes/AlertesPrioritairesHandler.php`
- `tests/Integration/Projet/`

## Critères de validation

- [ ] CA-2 et CA-3 en intégration PostgreSQL
- [ ] compte de l'en-tête cohérent avec la liste
- [ ] `EXPLAIN` joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
