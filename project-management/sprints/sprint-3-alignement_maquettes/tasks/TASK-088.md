# TASK-088: Composants CarteKpi et Badge

## Métadonnées
- **ID**: TASK-088
- **US**: US-030
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-078
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

CarteKpi : libellé, valeur, puce de variation, note, état absent. Badge : critique, à surveiller, sous contrôle, avec icône et texte.

## Fichiers à créer ou modifier

- `templates/components/CarteKpi.html.twig`
- `templates/components/Badge.html.twig`
- `assets/styles/kpi.css`
- `assets/styles/badge.css`

## Critères de validation

- [ ] jamais « 0 » pour une absence

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
