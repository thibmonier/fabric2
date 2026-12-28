# TASK-049: Reste à faire, budget révisé et faits quotidiens

## Métadonnées
- **ID**: TASK-049
- **US**: US-006
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Table `reste_a_faire` (ajout seul, saisi_par, saisi_le), budget révisé du projet, table `fait_quotidien_projet` (ADR-003), migration réversible.

## Fichiers à créer ou modifier

- `src/Projet/`
- `src/Statistiques/`
- `migrations/`

## Critères de validation

- [ ] migration up/down/up
- [ ] contraintes de l'ERD

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
