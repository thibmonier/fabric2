# TASK-209: Règles du point manquant et du reste à faire non actualisé

## Métadonnées
- **ID**: TASK-209
- **US**: US-016
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-208
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Règle `RegleTemps` pour le point hebdomadaire de la semaine absent et pour un reste à faire saisi depuis plus de N jours (seuil en base, horloge injectée), alimentées par `PointHebdoRepository` et `ResteAFaireRepository`.

## Fichiers à créer ou modifier

- `src/Projet/Domain/RegleSansPointHebdo.php`
- `src/Projet/Domain/RegleResteAFaireAncien.php`
- `tests/Unit/Projet/Domain/`

## Critères de validation

- [ ] règles testées à 100 %
- [ ] aucune alerte sans donnée de référence

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
