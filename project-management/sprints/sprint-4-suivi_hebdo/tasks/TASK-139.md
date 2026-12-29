# TASK-139: Règle EcheanceNonFacturee avec horloge injectée

## Métadonnées
- **ID**: TASK-139
- **US**: US-009
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-138
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Seuils 5 jours (orange) et 15 jours (rouge), alerte close si facturée ; `Horloge` injectée ; recalcul des statuts.

## Fichiers à créer ou modifier

- `src/Projet/Domain/`
- `src/Projet/Application/RecalculerEcheances/`

## Critères de validation

- [ ] CA-2 à CA-4 couverts
- [ ] tests unitaires à 100 % sur la règle

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
