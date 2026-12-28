# TASK-101: Section Calcul de la marge et état masqué

## Métadonnées
- **ID**: TASK-101
- **US**: US-032
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-100
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Lignes libellé et montant (contrat, coût du consommé, coût du reste, marge) ; état masqué : « Masquée », motif, aucun euro.

## Fichiers à créer ou modifier

- `templates/projets/voir.html.twig`

## Critères de validation

- [ ] aucun euro dans le HTML si masqué

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
