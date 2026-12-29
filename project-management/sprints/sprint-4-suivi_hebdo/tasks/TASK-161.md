# TASK-161: Règle de statut global justifié et rouge imposé

## Métadonnées
- **ID**: TASK-161
- **US**: US-012
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-160, TASK-155
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Statut plus favorable que le pire axe sans justification : 422 par champ ; seuil « consommé > budget révisé » évalué directement, statut affiché rouge (`StatutCalcule` de US-016 non livré : `shortcut:` documenté).

## Fichiers à créer ou modifier

- `src/Projet/Domain/`
- `src/Projet/Application/EnregistrerPointHebdo/`

## Critères de validation

- [ ] CA-2 à CA-5 couverts
- [ ] règle testée à 100 %

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
