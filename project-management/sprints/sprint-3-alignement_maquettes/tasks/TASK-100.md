# TASK-100: Cartes KPI de la fiche

## Métadonnées
- **ID**: TASK-100
- **US**: US-032
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-099
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Atterrissage (puce de dérive, note consommé + restant pour vendu), Marge à terminaison (vendue et écart), Avancement, Facturé indisponible ; détails de formule conservés.

## Fichiers à créer ou modifier

- `templates/projets/voir.html.twig`

## Critères de validation

- [ ] `data-indicateur` et `data-detail` conservés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
