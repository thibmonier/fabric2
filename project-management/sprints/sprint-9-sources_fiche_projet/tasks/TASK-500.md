# TASK-500: Behat des écarts de la démonstration du sprint 8

## Métadonnées
- **ID**: TASK-500
- **US**: US-066
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-496, TASK-497, TASK-498, TASK-499
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

CA-1 à CA-5 ; phrases préfixées « Sur le dashboard Projets, … » ; axe-core sur le dashboard Projets et sur Temps dans les deux thèmes ; le nuage dit « 8 projets sur 12 » sur le jeu fictif.

## Fichiers à créer ou modifier

- `features/dashboard/ecarts-demo-sprint-8.feature`
- `tests/Behat/EcartsDemoSprint8Context.php`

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
