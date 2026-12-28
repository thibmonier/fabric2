# TASK-062: Formules MargeVendue et MargeATerminaison

## Métadonnées
- **ID**: TASK-062
- **US**: US-008
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-050
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Formules pures du CDC §10 ; « non calculable » si le montant est nul ; 100 % de couverture.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/`

## Critères de validation

- [ ] CA-5 couvert
- [ ] 100 % de couverture

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
