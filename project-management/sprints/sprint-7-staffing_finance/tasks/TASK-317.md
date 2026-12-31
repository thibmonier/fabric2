# TASK-317: Non-régression : santé, synthèse IA et couches

## Métadonnées
- **ID**: TASK-317
- **US**: US-050
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-315, TASK-316
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Relancer les scénarios de santé du projet, d'alertes et de synthèse IA ; ajouter un test d'architecture (Deptrac déjà en CI) qui échoue si `src/Projet` référence la table `collaborateur`.

## Fichiers à créer ou modifier

- `features/projet/synthese-ia.feature`
- `features/accueil/`
- `tests/Architecture/`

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

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
