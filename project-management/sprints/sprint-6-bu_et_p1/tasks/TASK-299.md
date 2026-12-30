# TASK-299: Journal appel_ia (migration lane D)

## Métadonnées
- **ID**: TASK-299
- **US**: US-025
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Migration réversible `Version2026123104xxxx` : table `appel_ia` (id, profil, appele_le, taille_entree, duree_ms, resultat) sans aucun contenu ; index `(profil, appele_le)` pour le plafond du jour.

## Fichiers à créer ou modifier

- `migrations/Version2026123104*.php`
- `src/Projet/Infrastructure/Doctrine/DbalJournalAppelsIa.php`

## Critères de validation

- [ ] migration up/down/up
- [ ] aucune colonne de texte libre

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
