# TASK-212: Statut rouge imposé par le calcul dans l'enregistrement du point

## Métadonnées
- **ID**: TASK-212
- **US**: US-016
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-210
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`EnregistrerPointHebdoHandler` lit `StatutCalcule` au lieu de `SeuilCritique` : un statut vert justifié ne masque pas le rouge (CA-4) ; suppression de `SeuilCritique` et de son `shortcut:`.

## Fichiers à créer ou modifier

- `src/Projet/Application/EnregistrerPointHebdo/`
- `src/Projet/Domain/SeuilCritique.php`
- `tests/Unit/Projet/`

## Critères de validation

- [ ] CA-4 couvert
- [ ] plus aucune référence à `SeuilCritique`

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
