# TASK-225: Carte Alertes de l'accueil du chef de projet

## Métadonnées
- **ID**: TASK-225
- **US**: US-017
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-220, TASK-221, TASK-216
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Composant `AlertesPrioritaires` (gravité en libellé, explication en une ligne, action) dans `chef_de_projet.html.twig` ; état « Aucune alerte » ; titre « N alertes sur vos M projets ».

## Fichiers à créer ou modifier

- `templates/accueil/chef_de_projet.html.twig`
- `templates/components/AlertesPrioritaires.html.twig`
- `src/Acces/Presentation/Web/AccueilController.php`
- `assets/styles/accueil.css`
- `assets/styles/alerte.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] lisible sans défilement à 1 440 px

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
