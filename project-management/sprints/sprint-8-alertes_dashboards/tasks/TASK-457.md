# TASK-457: Point hebdomadaire : actions de risque échues en tête

## Métadonnées
- **ID**: TASK-457
- **US**: US-060
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-456
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `PointHebdoAOuvrirHandler` et `PointHebdoNouveauProvider` exposent `risquesEchus` (risque ouvert dont l'action est échue, plus anciens d'abord) ; le bandeau vient avant toute autre section (CA-4) ; une action clôturée ou un risque clos n'y figure plus. Même source pour l'écran et l'API.

## Fichiers à créer ou modifier

- `src/Projet/Application/PointHebdoAOuvrir/PointHebdoAOuvrirHandler.php`
- `src/Projet/Application/PointHebdoNouveau/`
- `src/Projet/Presentation/Api/PointHebdoNouveauProvider.php`
- `src/Projet/Presentation/Web/PointHebdo.php`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-4 au niveau application
- [ ] ordre et bornes testés
- [ ] parité API

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
