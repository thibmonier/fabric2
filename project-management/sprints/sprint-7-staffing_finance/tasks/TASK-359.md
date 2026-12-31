# TASK-359: Table besoin (migration lane C)

## Métadonnées
- **ID**: TASK-359
- **US**: US-047
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-346
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Migration réversible `Version2027010402xxxx` : table `besoin` (id, projet_id, profil_code, jours_par_semaine, du, au, certitude `ferme|probable`, declare_par, declare_le), contraintes `CHECK` (jours > 0, au ≥ du, du = lundi), index `(projet_id, du)`. Clé étrangère vers `projet` ajoutée à la main comme pour les autres tables hors mapping.

## Fichiers à créer ou modifier

- `migrations/Version2027010402*.php`
- `src/Projet/Infrastructure/Doctrine/mapping/`
- `src/Projet/Domain/Besoin.php`

## Critères de validation

- [ ] migration up/down/up
- [ ] contraintes testées par `SchemaImportTest` ou équivalent
- [ ] `Tools/verifier-migrations.php --plage=2027010402` vert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
