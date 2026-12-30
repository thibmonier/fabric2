# TASK-254: Badge de la carte Facturation en retard dans la carte à 1 470 px

## Métadonnées
- **ID**: TASK-254
- **US**: US-041
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-248
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Le badge de variation (`white-space: nowrap`) et la valeur (`nowrap`) dépassent la carte quand le libellé est long : `kpi__ligne` passe à la ligne (`flex-wrap`), le badge peut revenir à la ligne dans une carte. Cas d'essai ajouté à l'outil de vérification : aucun enfant de `.kpi` ne dépasse son bord à 1 470 px et à 375 px.

## Fichiers à créer ou modifier

- `assets/styles/kpi.css`
- `assets/styles/badge.css`
- `templates/components/CarteKpi.html.twig`
- `Tools/verifier-mobile.mjs`

## Critères de validation

- [ ] badge dans la carte à 1 470 px et à 375 px, en clair et en sombre
- [ ] aucun autre `kpi` modifié visuellement hors débordement

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
