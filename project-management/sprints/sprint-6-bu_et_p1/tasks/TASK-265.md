# TASK-265: Sous-écran « Échéancier »

## Métadonnées
- **ID**: TASK-265
- **US**: US-040
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-262, TASK-261
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Échéancier complet (`_echeancier.html.twig`) dans `/projets/{id}/echeancier` selon `echeancier-projet*.html`, montants masqués quand la marge l'est ; la fiche garde le résumé des prochaines échéances.

## Fichiers à créer ou modifier

- `templates/projets/echeancier.html.twig`
- `templates/projets/_echeancier.html.twig`
- `assets/styles/echeancier.css`
- `features/projet/echeancier.feature`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] aucun euro quand la marge est masquée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
