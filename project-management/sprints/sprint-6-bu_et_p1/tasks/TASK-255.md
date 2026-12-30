# TASK-255: Variation et tendance dans les décisions à prendre

## Métadonnées
- **ID**: TASK-255
- **US**: US-041
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Test rouge d'abord. `DecisionAPrendre` gagne `?string $variationSemaineJours` (atterrissage d'aujourd'hui moins celui du dimanche précédent, signé) et `list<?string> $tendance` + `?string $venduJours` ; `DecisionsAPrendreHandler` les lit dans `ProjetListe::$tendance` déjà chargé par `ListerProjetsHandler` (une seule requête `TendancesLecture`, pas de requête de plus). Une valeur manquante reste nulle, jamais zéro. L'API des décisions expose les mêmes champs.

## Fichiers à créer ou modifier

- `src/Projet/Application/DecisionsAPrendre/DecisionAPrendre.php`
- `src/Projet/Application/DecisionsAPrendre/DecisionsAPrendreHandler.php`
- `src/Projet/Presentation/Api/DecisionApi.php`
- `src/Projet/Presentation/Api/DecisionsApi.php`
- `docs/openapi.json`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] variation signée et tendance testées, historique manquant nul
- [ ] aucune requête SQL ajoutée à l'accueil
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
