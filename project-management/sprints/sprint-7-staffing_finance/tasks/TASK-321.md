# TASK-321: Découper `ChiffreBuVue` (246 lignes) et `MoisChiffres`

## Métadonnées
- **ID**: TASK-321
- **US**: US-049
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-320
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`ChiffreBuVue` ne porte plus la mise en forme de chaque indicateur : chaque stratégie fournit sa vue (valeur affichée, cible, sous-ligne), `ChiffreBuVue` ne fait que l'assembler. `MoisChiffres` (124 lignes) est découpé par famille de données (temps, affectations, contrats, échéances). Mêmes `data-*`, mêmes attributs d'accessibilité.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Web/ChiffreBuVue.php`
- `src/Statistiques/Presentation/Web/BlocChiffresBu.php`
- `src/Statistiques/Domain/MoisChiffres.php`
- `templates/components/ChiffresBu.html.twig`
- `tests/Unit/Statistiques/Presentation/`

## Critères de validation

- [ ] classes ≤ 200 lignes
- [ ] aucune différence de rendu (caractérisation et Behat de l'US-020 verts)
- [ ] `data-*` conservés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
