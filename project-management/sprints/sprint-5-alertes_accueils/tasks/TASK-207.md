# TASK-207: Alerte généralisée, seuils historisés et santé calculée

## Métadonnées
- **ID**: TASK-207
- **US**: US-016
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-206, TASK-196
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Migration réversible (plage de la lane B) : `alerte.echeance_id` nullable, colonnes `valeur`, `seuil`, `unite`, index unique partiel `(projet_id, regle) WHERE echeance_id IS NULL AND close_le IS NULL` et index des alertes ouvertes ; `seuil` gagne `valeur NUMERIC`, `unite`, `valide_depuis` (historisé), avec reprise des seuils d'échéance et semences dérive, intercontrat (10 % / 15 %) ; `fait_quotidien_projet.sante_calculee`.

## Fichiers à créer ou modifier

- `migrations/`
- `src/Projet/Domain/Alerte.php`
- `src/Projet/Domain/SeuilsRepository.php`
- `src/Projet/Infrastructure/Doctrine/DbalAlerteRepository.php`
- `src/Projet/Infrastructure/Doctrine/DbalSeuilsRepository.php`

## Critères de validation

- [ ] migration up/down/up
- [ ] alertes d'échéance existantes conservées
- [ ] un seul index partiel par règle et projet

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
