# TASK-524: Index du reste à faire par lot et profil (migration lane B)

## Métadonnées
- **ID**: TASK-524
- **US**: US-063
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-522
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Migration réversible `Version2027010601xxxx` : index `(lot_id, profil_code, saisi_le DESC)` sur `reste_a_faire`, `CHECK` sur les jours déjà présent ; aucune colonne nouvelle ; `EXPLAIN` sur 100 000 lignes joint. `Tools/verifier-migrations.php --plage=2027010601` vert.

## Fichiers à créer ou modifier

- `migrations/Version2027010601*.php`
- `src/Projet/Infrastructure/Doctrine/mapping/ResteAFaire.orm.xml`
- `docs/format-commun.md`

## Critères de validation

- [ ] migration up/down/up
- [ ] `Tools/verifier-migrations.php --plage=2027010601` vert
- [ ] `EXPLAIN` joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
