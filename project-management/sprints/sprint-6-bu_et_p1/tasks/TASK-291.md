# TASK-291: Adaptateur Float vers le format commun et correspondances

## Métadonnées
- **ID**: TASK-291
- **US**: US-024
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-290
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`FloatSourceAdapter` implémente `SourceAdapter` (l'emplacement est symbolique : rien à déposer) et produit un `LotImport` d'affectations ; `AdaptateurParSource` choisit CSV ou Float selon le code de source, pour que `ImporterLotHandler` reste inchangé (ADR-004) ; une personne Float inconnue devient l'anomalie `identifiant_inconnu` (CA-2) par le validateur existant ; mêmes données écrites qu'avec le CSV pour un même lot.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Float/FloatSourceAdapter.php`
- `src/Integration/Infrastructure/AdaptateurParSource.php`
- `config/services.yaml`
- `tests/Unit/Integration/`
- `tests/Integration/Integration/`

## Critères de validation

- [ ] CA-1 et CA-2 couverts en intégration
- [ ] `ImporterLotHandler` non modifié
- [ ] lot Float et lot CSV équivalents

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
