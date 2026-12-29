# TASK-230: Requête DecisionsAPrendre

## Métadonnées
- **ID**: TASK-230
- **US**: US-018
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-210
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Une décision par projet rouge (chiffres, cause et options de l'arbitrage ouvert ou du dernier point, échéance) et par arbitrage ouvert (accès direct à la réponse), « Aucune analyse du chef de projet » pour un rouge sans point ; un orange avec analyse n'y figure pas (CA-2) ; réutilise `ArbitragesOuvertsHandler` et `PointHebdoRepository`. Coûts masqués selon `MasquageCouts`.

## Fichiers à créer ou modifier

- `src/Projet/Application/DecisionsAPrendre/`
- `src/Projet/Application/Arbitrage/ArbitragesOuvertsHandler.php`
- `src/Projet/Domain/PointHebdoRepository.php`

## Critères de validation

- [ ] CA-1 à CA-4 couverts
- [ ] ≤ 15 requêtes SQL pour l'accueil

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
