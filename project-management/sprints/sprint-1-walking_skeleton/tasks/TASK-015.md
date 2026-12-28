# TASK-015: Port SourceAdapter et CsvSourceAdapter

## Métadonnées
- **ID**: TASK-015
- **US**: US-002
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-014
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Port `SourceAdapter` et adaptateur CSV au format commun (ADR-004) : séparateur `;`, en-têtes attendus, fichier ≤ 10 Mo, rejet 422 sans écriture sinon.

## Fichiers à créer ou modifier

- `src/Integration/Domain/SourceAdapter.php`
- `src/Integration/Infrastructure/Csv/CsvSourceAdapter.php`

## Critères de validation

- [ ] CA-4 : en-têtes manquants ou > 10 Mo rejetés, rien d'écrit

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-1-walking_skeleton. Commandes via Docker (`docker compose exec php …`).
