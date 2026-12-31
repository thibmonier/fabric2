# TASK-340: Jeu Float simulé et correspondances alignés sur les clés de demo

## Métadonnées
- **ID**: TASK-340
- **US**: US-043
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Les `people_id` et `project_id` du fichier `fixtures/float/affectations.json` (C001, P001…) n'ont aucune correspondance sur demo, d'où 8 anomalies sur 8. Poser dans les fixtures les `correspondance` Float → collaborateurs et projets du jeu fictif (même règle que pour Everwin, `SourcesFixtures`), et aligner le JSON sur des identifiants Float vraisemblables ; garder une ligne volontairement inconnue pour la démonstration des anomalies (CA-2). Rechargeable sans doublon.

## Fichiers à créer ou modifier

- `fixtures/float/affectations.json`
- `src/Integration/Infrastructure/Fixtures/SourcesFixtures.php`
- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `src/Integration/Infrastructure/Float/AffectationsFloatSimulees.php`
- `tests/Integration/Integration/`

## Critères de validation

- [ ] import simulé sur le jeu fictif : une seule anomalie volontaire
- [ ] rechargeable sans doublon
- [ ] aucune donnée réelle

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
