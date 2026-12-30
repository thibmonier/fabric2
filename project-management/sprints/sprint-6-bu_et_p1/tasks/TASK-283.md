# TASK-283: Dernier import appliqué par source et seuil d'ancienneté

## Métadonnées
- **ID**: TASK-283
- **US**: US-023
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Test rouge d'abord. Port `FraicheurSources` dans `Shared/Application` (modèle : `DernierImport`), implémentation DBAL dans Integration : par source la date `MAX(applique_le)` des seuls imports appliqués (un import rejeté ne compte pas, CA-5), `null` pour une source jamais importée (CA-4) ; ancienneté au-delà de 2 jours lue dans `seuil` (migration de semence, plage de la lane C `Version2026123103xxxx`).

## Fichiers à créer ou modifier

- `src/Shared/Application/FraicheurSources.php`
- `src/Integration/Infrastructure/Doctrine/DbalFraicheurSources.php`
- `migrations/Version2026123103*.php`
- `tests/Integration/Integration/FraicheurSourcesTest.php`

## Critères de validation

- [ ] CA-4 et CA-5 couverts en intégration PostgreSQL
- [ ] seuil modifiable en base
- [ ] migration up/down/up

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
