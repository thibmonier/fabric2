# TASK-206: Règles du CDC §10, seuils par défaut et ADR du moteur

## Métadonnées
- **ID**: TASK-206
- **US**: US-016
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Tableau des règles évaluées au prototype (dérive orange ≥ 5 % / rouge ≥ 10 % d'après la maquette, consommé > budget révisé, échéance non facturée existante, point hebdomadaire manquant, reste à faire non actualisé), leur niveau, leur formule et leur seuil par défaut ; décision sur `statut_calcule` (colonne déjà occupée par la complétude du fait : nouvelle colonne `sante_calculee`) ; ADR-008 du moteur. Les seuils non validés par la finance restent isolés et modifiables (ADR-003).

## Fichiers à créer ou modifier

- `docs/adr/ADR-008-moteur-alertes.md`
- `project-management/backlog/user-stories/US-016-moteur-alertes-rouge-automatique.md`
- `project-management/tech-spec.md`

## Critères de validation

- [ ] tableau règle / seuil / niveau validé par le PO
- [ ] ADR-008 au statut accepté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
