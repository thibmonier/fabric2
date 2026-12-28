# TASK-038: Empreinte du lot et statut « déjà appliqué »

## Métadonnées
- **ID**: TASK-038
- **US**: US-005
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-032
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Empreinte SHA-256 du fichier, `UNIQUE (source_id, empreinte)`, statut « déjà appliqué », migration réversible.

## Fichiers à créer ou modifier

- `src/Integration/`
- `migrations/`

## Critères de validation

- [ ] migration up/down/up

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
