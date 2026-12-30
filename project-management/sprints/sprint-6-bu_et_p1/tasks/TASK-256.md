# TASK-256: Colonnes « Cette semaine » et « 8 semaines » alimentées

## Métadonnées
- **ID**: TASK-256
- **US**: US-041
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-255
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`DecisionsAPrendre.html.twig` : remplacer `f.vide('semaine')` et `f.vide('huit-semaines')` par la variation (macro `signe`, `data-semaine`) et le composant `Courbe` comme `f.tendance` de la liste ; garder le tiret avec texte « Non disponible » quand la donnée manque.

## Fichiers à créer ou modifier

- `templates/components/DecisionsAPrendre.html.twig`
- `templates/projets/_indicateurs_liste.html.twig`
- `assets/styles/arbitrage.css`

## Critères de validation

- [ ] conforme à `accueil-directeur-alimente.html`
- [ ] état vide conservé quand l'historique manque

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
