# TASK-454: Table risque (migration lane D)

## Métadonnées
- **ID**: TASK-454
- **US**: US-060
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Migration réversible `Version2027010502xxxx` : table `risque` (id, projet_id, libelle, gravite `faible|moyenne|elevee`, action, responsable, echeance DATE, statut `ouvert|clos`, cree_par, cree_le, clos_le), `CHECK` sur gravité et statut, index `(projet_id, statut)`. Clé étrangère vers `projet` ajoutée à la main comme pour `besoin`. `Tools/verifier-migrations.php --plage=2027010502` vert.

## Fichiers à créer ou modifier

- `migrations/Version2027010502*.php`
- `src/Projet/Infrastructure/Doctrine/mapping/`
- `src/Projet/Domain/Risque.php`
- `docs/format-commun.md`

## Critères de validation

- [ ] migration up/down/up
- [ ] contraintes testées
- [ ] `Tools/verifier-migrations.php --plage=2027010502` vert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
