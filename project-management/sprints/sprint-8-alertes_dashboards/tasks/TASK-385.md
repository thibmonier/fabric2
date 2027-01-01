# TASK-385: Non-régression de la sonde : états et absence de secret

## Métadonnées
- **ID**: TASK-385
- **US**: US-052
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-384
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Les quatre états (joignable, refusé 401 ou 403, refusé facturation, injoignable), le cas non configuré sans appel réseau, et une réponse qui cite la clé pour prouver que la sortie ne la contient pas ; la preuve « GET seul » de Float reste verte.

## Fichiers à créer ou modifier

- `tests/Unit/Integration/Presentation/Cli/`
- `features/integration/float.feature`
- `tests/Behat/ConnecteursContext.php`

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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
