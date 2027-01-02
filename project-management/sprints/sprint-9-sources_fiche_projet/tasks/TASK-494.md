# TASK-494: Behat des onglets : navigation, clavier, 375 px, 404

## Métadonnées
- **ID**: TASK-494
- **US**: US-064
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-493
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

CA-1 à CA-6 ; changement d'onglet par Turbo sans recharger l'en-tête ; navigation aux flèches ; axe-core dans les deux thèmes ; les scénarios existants du point hebdomadaire, de l'échéancier et du détail des temps suivent leurs nouvelles adresses.

## Fichiers à créer ou modifier

- `features/projet/onglets.feature`
- `tests/Behat/ProjetContext.php`
- `tests/Js/onglets.test.js`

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
