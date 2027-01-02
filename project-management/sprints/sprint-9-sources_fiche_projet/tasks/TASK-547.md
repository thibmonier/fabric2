# TASK-547: ADR-011 complété : préparation du point CP / DP par l'IA

## Métadonnées
- **ID**: TASK-547
- **US**: US-070
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Compléter l'ADR-011 : consigne de la préparation (éléments sourcés, au plus dix), données envoyées (notes pseudonymisées par `Pseudonymiseur`, 4 semaines), rejet des éléments sans source, plafond d'appels partagé avec la synthèse, adaptateur simulé par défaut et réel seulement avec clé et fonction activée, aucun appel réel en test (le PO l'exige), journal d'appels sans contenu. À valider avec le PO.

## Fichiers à créer ou modifier

- `docs/adr/ADR-011-connecteurs-externes.md`
- `project-management/backlog/user-stories/US-070-preparation-point-cp-dp-ia.md`

## Critères de validation

- [ ] règles de données, de plafond et de test consignées
- [ ] validation du PO

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
