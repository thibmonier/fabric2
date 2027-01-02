# TASK-518: Obtenir et analyser un exemple d'export Everwin (bloqué : exemple du PO)

## Métadonnées
- **ID**: TASK-518
- **US**: US-071
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-508
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

BLOQUÉE tant que le PO n'a pas transmis un exemple d'export Everwin, anonymisé. Décrire le format dans `docs/format-commun.md` (préambule, colonnes, unités, clés de rapprochement), vérifier qu'il porte les temps passés par personne et par projet (période, unité, clés de la personne et du projet), et confirmer ou corriger l'estimation des tâches suivantes. Ne jamais versionner un export réel : créer une fixture fictive de même forme.

## Fichiers à créer ou modifier

- `docs/format-commun.md`
- `fixtures/everwin/export-fictif.csv`
- `project-management/backlog/user-stories/US-071-adaptateur-everwin-csv.md`

## Critères de validation

- [ ] format décrit et fixture fictive créée
- [ ] estimation des tâches suivantes confirmée ou révisée avec le PO

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
