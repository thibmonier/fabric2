# TASK-442: Filtres communs : FiltresDashboard (listes fermées, paramètres d'adresse)

## Métadonnées
- **ID**: TASK-442
- **US**: US-058
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-431
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `FiltresDashboard` (client, type de projet, chef de projet, santé, période, horizon, profil) en domaine : valeurs valides dans des listes fermées, paramètres d'adresse lus et écrits, filtre vide = aucun filtre ; remplace `FiltresFinance` et le filtre d'horizon de `RessourcesController` sans changer leurs adresses existantes (alias conservés).

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/FiltresDashboard.php`
- `src/Statistiques/Domain/FiltresFinance.php`
- `src/Statistiques/Application/ConsulterRessources/HorizonRessources.php`
- `tests/Unit/Statistiques/Domain/`

## Critères de validation

- [ ] CA-5 couvert au niveau domaine
- [ ] adresses existantes de `/finance` et `/staffing` inchangées
- [ ] un seul type de filtre

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
