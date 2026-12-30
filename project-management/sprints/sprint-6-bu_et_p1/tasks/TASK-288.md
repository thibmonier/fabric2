# TASK-288: ADR-010 : connecteur Float en lecture seule

## Métadonnées
- **ID**: TASK-288
- **US**: US-024
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Relire la documentation de l'API Float (version, authentification Bearer, en-tête `User-Agent` exigé, pagination, champs des personnes, projets et allocations) et en tirer le mappage vers le format commun (`docs/format-commun.md`) ; décisions : port `AffectationsFloat` (GET seulement), adaptateur réel activé par la seule présence de `FLOAT_API_TOKEN`, adaptateur simulé sinon (dev, test, demo), fréquence quotidienne à 06:00 (Europe/Paris), échantillon réel testé hors dépôt (PT-03). Les noms de champs sont à vérifier sur la documentation officielle : rien n'a été confirmé au moment du découpage.

## Fichiers à créer ou modifier

- `docs/adr/ADR-010-connecteur-float.md`
- `docs/format-commun.md`
- `project-management/backlog/user-stories/US-024-connecteur-float-lecture-seule.md`

## Critères de validation

- [ ] mappage champ à champ validé par le PO
- [ ] ADR-010 au statut accepté
- [ ] variables d'environnement documentées, sans valeur

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
