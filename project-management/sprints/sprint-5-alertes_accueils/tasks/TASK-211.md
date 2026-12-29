# TASK-211: Recalcul déclenché après import et saisie, réessai et file d'échec

## Métadonnées
- **ID**: TASK-211
- **US**: US-016
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-210
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Message `RecalculerProjet` (async) émis par un port de Shared à la fin d'un lot importé, à l'enregistrement d'un point hebdomadaire et d'un reste à faire ; 3 réessais puis file `failed` sans alerte fausse (le recalcul d'un projet est atomique). Aucune dépendance de Integration vers Projet.

## Fichiers à créer ou modifier

- `src/Shared/Application/ProjetsModifies.php`
- `src/Projet/Application/EvaluerRegles/RecalculerProjetMessage.php`
- `src/Integration/Application/ImporterLotHandler.php`
- `src/Projet/Application/EnregistrerPointHebdo/`
- `config/packages/messenger.yaml`

## Critères de validation

- [ ] CA-5 couvert (échec, réessai, file, aucune alerte fausse)
- [ ] Deptrac vert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
