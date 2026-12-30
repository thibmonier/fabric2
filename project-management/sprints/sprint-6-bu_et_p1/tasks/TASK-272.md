# TASK-272: Cibles de la BU en base (migration lane B)

## Métadonnées
- **ID**: TASK-272
- **US**: US-020
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-271
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Migration réversible `Version20261231 02xxxx` : semences des cibles dans la table `seuil` historisée du sprint 5 (`valeur`, `unite`, `valide_depuis`) pour `tace_cible`, `ca_produit_min`, `ca_produit_max` ; index nécessaires aux agrégats mensuels sur `temps`, `affectation` et `echeance` si `EXPLAIN` en montre le besoin. Pas de nouvelle table tant que la lecture reste sous 200 ms (même `shortcut:` que `ActiviteQuatreSemaines`).

## Fichiers à créer ou modifier

- `migrations/Version2026123102*.php`
- `src/Projet/Infrastructure/Doctrine/DbalSeuilsRepository.php`
- `docs/format-commun.md`

## Critères de validation

- [ ] migration up/down/up
- [ ] cibles lues depuis la base, aucune en dur
- [ ] `Tools/verifier-migrations.php --plage=2026123102` vert

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
