# TASK-075: Garde CI contre les styles inline

## Métadonnées
- **ID**: TASK-075
- **US**: US-027
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Étape CI et script composer qui échouent si `style=` apparaît dans templates/ (test du script sur un gabarit fautif).

## Fichiers à créer ou modifier

- `.github/workflows/ci.yml`
- `Tools/`

## Critères de validation

- [ ] la CI échoue sur un `style=` ajouté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
