# TASK-202: Requête FacturationEnRetard

## Métadonnées
- **ID**: TASK-202
- **US**: US-039
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Handler de lecture qui additionne les montants des échéances portant une alerte `echeance_non_facturee` ouverte et donne la plus ancienne (projet, jours de retard) ; réservé au directeur (`ProjetVoter`), montant masqué comme `AlerteEcheance::sansMontant` quand les coûts ne sont pas visibles. Port `AlerteRepository`/`EcheanceRepository` étendu d'une méthode, implémentée en DBAL.

## Fichiers à créer ou modifier

- `src/Projet/Application/FacturationEnRetard/FacturationEnRetardHandler.php`
- `src/Projet/Domain/EcheanceRepository.php`
- `src/Projet/Infrastructure/Doctrine/DbalEcheanceRepository.php`
- `tests/Unit/Projet/Application/FacturationEnRetardHandlerTest.php`
- `tests/Integration/Projet/`

## Critères de validation

- [ ] CA-1 à CA-3 couverts en intégration PostgreSQL
- [ ] horloge injectée
- [ ] une requête SQL

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
