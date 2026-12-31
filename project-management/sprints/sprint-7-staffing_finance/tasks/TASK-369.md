# TASK-369: Requête ConsulterFinance, droit du directeur et masquage des coûts

## Métadonnées
- **ID**: TASK-369
- **US**: US-048
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-368
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`ConsulterFinanceHandler` (période, client, type dans des listes fermées, horloge injectée, fraîcheur), `DroitFinance` (`BU_VOIR_FINANCE`, directeur et administrateur ; refus du CP, CA-6), marge vendue, marge à terminaison et marge perdue absentes quand les coûts sont masqués (`MasquageCouts`, CA-5) : ni valeur, ni total, ni tri sur ces colonnes.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ConsulterFinance/ConsulterFinanceHandler.php`
- `src/Statistiques/Application/ConsulterFinance/Finance.php`
- `src/Statistiques/Presentation/DroitFinance.php`
- `src/Shared/Application/MasquageCouts.php`
- `tests/Unit/Statistiques/Application/`

## Critères de validation

- [ ] CA-1, CA-4, CA-5 et CA-6 au niveau application
- [ ] aucune marge déductible quand les coûts sont masqués (testé sur les totaux et le tri)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
