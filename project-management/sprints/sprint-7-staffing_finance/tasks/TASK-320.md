# TASK-320: Interface `Indicateur` et une stratégie par indicateur de la BU

## Métadonnées
- **ID**: TASK-320
- **US**: US-049
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-319
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`IndicateurBu` (130 lignes, 7 `match` sur le type) devient une interface `Indicateur` (code, libellé, calcul à partir de `MoisChiffres`, niveau, formule) et 8 classes (TACE, intercontrat, congés, CA produit, marge, TJM réalisé, carnet, facturation du mois). Registre injecté par une balise de service (`app.indicateur_bu`), ordre d'affichage porté par la stratégie. Plus aucun `match` sur le type ; ajout d'un indicateur de test sans modifier le handler (CA-2).

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ChiffresBu/IndicateurBu.php`
- `src/Statistiques/Application/ChiffresBu/Indicateur.php`
- `src/Statistiques/Application/ChiffresBu/Indicateurs/`
- `src/Statistiques/Application/ChiffresBu/ChiffresBuHandler.php`
- `config/services.yaml`
- `tests/Unit/Statistiques/Application/ChiffresBu/`

## Critères de validation

- [ ] tests de caractérisation inchangés et verts
- [ ] ajout d'un indicateur sans modifier `ChiffresBuHandler` (testé)
- [ ] méthodes ≤ 20 lignes, classes ≤ 200 lignes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
