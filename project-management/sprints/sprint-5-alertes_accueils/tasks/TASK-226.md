# TASK-226: Page liste des alertes et détail d'une alerte

## Métadonnées
- **ID**: TASK-226
- **US**: US-017
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-219, TASK-222
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Route `/alertes` et `/alertes/{id}` (règle, valeur, seuil, lien d'action), entrée du menu, retour à l'accueil.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/AlertesController.php`
- `templates/alertes/index.html.twig`
- `templates/alertes/voir.html.twig`
- `assets/styles/alerte.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] navigation clavier

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
