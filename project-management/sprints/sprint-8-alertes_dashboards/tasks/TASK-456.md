# TASK-456: Commandes DeclarerRisque, ModifierRisque, CloreRisque et ListerRisques

## Métadonnées
- **ID**: TASK-456
- **US**: US-060
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-455
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. Quatre handlers, droit `PROJET_GERER_RISQUES` dans `ProjetVoter` (responsable du projet ; le directeur lit), 403 hors périmètre (CA-6), pas d'IDOR à la clôture ni à la modification, auteur stocké par code de compte, jamais en clair.

## Fichiers à créer ou modifier

- `src/Projet/Application/Risques/DeclarerRisqueHandler.php`
- `src/Projet/Application/Risques/ModifierRisqueHandler.php`
- `src/Projet/Application/Risques/CloreRisqueHandler.php`
- `src/Projet/Application/Risques/ListerRisquesHandler.php`
- `src/Acces/Infrastructure/Security/ProjetVoter.php`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-1, CA-5 et CA-6 au niveau application
- [ ] aucun IDOR (testé)
- [ ] message par champ

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
