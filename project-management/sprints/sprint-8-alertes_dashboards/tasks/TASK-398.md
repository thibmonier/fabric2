# TASK-398: « À traiter » et tableau des profils sur la même fenêtre nommée

## Métadonnées
- **ID**: TASK-398
- **US**: US-051
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `PersonneLibre` / `LigneProfil` et la liste « À traiter » (`ConsulterRessourcesHandler`) n'utilisent pas la même fenêtre : « Aucun profil Développeur libre » face à « +15,50 j libres » sur S1 à S4. Aligner la règle sur une fenêtre unique nommée dans chaque titre de bloc (« S1 à S4 »), ou expliquer l'écart ; consigner la règle dans l'ADR-012.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ConsulterRessources/ConsulterRessourcesHandler.php`
- `src/Statistiques/Application/ConsulterRessources/LigneProfil.php`
- `src/Statistiques/Application/ConsulterRessources/ActionBesoin.php`
- `templates/staffing/ressources.html.twig`
- `docs/adr/ADR-012-ecrans-staffing-finance.md`
- `tests/Unit/Statistiques/Application/`

## Critères de validation

- [ ] CA-2 couvert
- [ ] fenêtre nommée dans chaque bloc
- [ ] ADR-012 à jour

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
