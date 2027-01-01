# TASK-411: Behat du contrôle des alertes et parité écran/API

## Métadonnées
- **ID**: TASK-411
- **US**: US-056
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-408, TASK-410
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

CA-1 à CA-5 ; parité écran/API : mêmes handlers, mêmes voters, mêmes réponses ; horloge figée ; le bandeau apparaît à 25 h et pas à 2 h.

## Fichiers à créer ou modifier

- `features/accueil/controle-alertes.feature`
- `tests/Behat/ControleAlertesContext.php`
- `tests/Integration/Parite/`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
