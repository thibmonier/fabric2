# TASK-540: Règle d'écart entre sources et tolérance

## Métadonnées
- **ID**: TASK-540
- **US**: US-069
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `EcartEntreSources` (domaine pur, horloge injectée) : « planifié sans temps » et « temps sans affectation » sur les semaines passées, tolérance lue dans `seuil` (0,5 j), valeur absente = `null` ; réutilise `TempsNonSaisis` (US-062). Tests paramétrés aux bornes (0,25 j, 0,5 j, 0,51 j, semaine courante exclue).

## Fichiers à créer ou modifier

- `src/Integration/Domain/EcartEntreSources.php`
- `src/Projet/Domain/TempsNonSaisis.php`
- `tests/Unit/Integration/Domain/`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-6 au niveau domaine
- [ ] bornes testées
- [ ] Infection sur `src/Integration/Domain` (MSI ≥ 80 %)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
