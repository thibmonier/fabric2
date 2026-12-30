# TASK-253: Infobulle et totaux du graphique d'activité

## Métadonnées
- **ID**: TASK-253
- **US**: US-041
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Test rouge d'abord dans `tests/Js/graphique-options.test.mjs`. `construireOptionsBarres` : un `tooltip.formatter` explicite (une ligne « nom : valeur unité » par série, séparés, sans la série d'annotations dont le nom est vide, ce qui supprime la ligne « 0 personnes » ; classe CSS d'infobulle dans `graphique.css`, jamais de style en ligne) ; marge droite de la grille calculée sur la plus longue annotation pour que les totaux en bout de barre ne soient plus coupés par le bord.

## Fichiers à créer ou modifier

- `assets/controllers/graphique_options.js`
- `assets/styles/graphique.css`
- `tests/Js/graphique-options.test.mjs`

## Critères de validation

- [ ] libellé et valeur séparés, aucune ligne sans libellé (testé)
- [ ] marge droite suffisante pour l'annotation la plus longue (testé)
- [ ] lisible en clair et en sombre

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
