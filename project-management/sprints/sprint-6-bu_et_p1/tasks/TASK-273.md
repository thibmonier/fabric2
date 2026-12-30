# TASK-273: Formules pures : TACE, CA produit, TJM réalisé, carnet, marge de la BU

## Métadonnées
- **ID**: TASK-273
- **US**: US-020
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4,5h
- **Temps passé**: 0h
- **Depends on**: TASK-271
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Domaine pur dans Statistiques, une classe par formule (`Tace`, `CaProduit`, `TjmRealise`, `CarnetCommandes`, `MargeBu`) et `NiveauCible` (sous la cible, dans la cible, au-dessus) ; réutilise `TauxIntercontrat`, `MargeATerminaison`, `ContratProjet` et `Quantite`. Tests paramétrés sur le tableau de l'ADR-009, à 100 %, valeurs absentes = `null`, jamais zéro.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/Tace.php`
- `src/Statistiques/Domain/CaProduit.php`
- `src/Statistiques/Domain/TjmRealise.php`
- `src/Statistiques/Domain/CarnetCommandes.php`
- `src/Statistiques/Domain/MargeBu.php`
- `src/Statistiques/Domain/NiveauCible.php`
- `tests/Unit/Statistiques/Domain/`

## Critères de validation

- [ ] CA-1 et CA-2 couverts (cible, sous la cible)
- [ ] formules testées à 100 %
- [ ] Infection sur `src/Statistiques/Domain` (MSI ≥ 80 %)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
