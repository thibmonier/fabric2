# TASK-277: Jeu fictif : 6 mois de temps, contrats et échéances

## Métadonnées
- **ID**: TASK-277
- **US**: US-020
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-272
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Étendre `GabaritDates` et les fixtures pour que les 6 derniers mois donnent des chiffres plausibles, dont un mois sous la cible de TACE et un indicateur « non disponible » ; dates relatives, aucune donnée réelle ; documenter toute colonne ajoutée dans `docs/format-commun.md`.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `src/Integration/Infrastructure/Fixtures/GabaritDates.php`
- `fixtures/csv/`
- `docs/format-commun.md`

## Critères de validation

- [ ] la démonstration montre un chiffre sous la cible et un chiffre indisponible
- [ ] suite de fixtures verte

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
