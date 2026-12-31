# TASK-330: Montant de la marge à terminaison dans les indicateurs (écran et API)

## Métadonnées
- **ID**: TASK-330
- **US**: US-045
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. `MargesProjet` / `MargeATerminaison` fournissent déjà le montant : l'exposer dans `FicheIndicateurs` et `IndicateursApi`, masqué avec la marge (`MasquageCouts`). Reste à faire non valorisé : valeur absente.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/MargesProjet.php`
- `src/Statistiques/Domain/MargeATerminaison.php`
- `src/Projet/Presentation/Web/FicheIndicateurs.php`
- `src/Projet/Presentation/Api/IndicateursApi.php`
- `docs/openapi.json`
- `tests/Unit/Statistiques/`

## Critères de validation

- [ ] CA-1, CA-2 et CA-3 au niveau application
- [ ] OpenAPI exporté
- [ ] aucune requête SQL de plus

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
