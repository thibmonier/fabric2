# TASK-224: Jeu fictif : alertes du portrait de la maquette

## Métadonnées
- **ID**: TASK-224
- **US**: US-017
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Compléter les CSV pour que les 4 projets du CP donnent 1 alerte critique (dérive 12,5 %), 2 à surveiller (dérive 5,6 %, échéance de 8 jours) et 1 projet sous contrôle, et le périmètre du directeur 3 projets critiques ; documenter dans `docs/format-commun.md` si une colonne est ajoutée.

## Fichiers à créer ou modifier

- `fixtures/csv/03-projets.csv`
- `fixtures/csv/05-temps.csv`
- `fixtures/csv/07-echeances.csv`
- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`

## Critères de validation

- [ ] la démonstration reproduit les chiffres de la maquette
- [ ] aucune donnée réelle

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
