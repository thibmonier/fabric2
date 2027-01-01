# TASK-393: En-tête de la coque replié à 375 px

## Métadonnées
- **ID**: TASK-393
- **US**: US-053
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-392
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Implémenter la maquette : au-dessous de 600 px, thème et profil dans un menu (`<details>` ou Stimulus existant, clavier et `aria-expanded`), recherche sous icône, titre visible sans défiler. Aucun `style=`. Vérifier les trois dashboards et l'accueil à 375 px.

## Fichiers à créer ou modifier

- `templates/components/Coque/Entete.html.twig`
- `templates/components/Coque/SelecteurTheme.html.twig`
- `assets/styles/coque.css`
- `assets/controllers/`

## Critères de validation

- [ ] CA-5 couvert
- [ ] conforme à la maquette claire et sombre
- [ ] 0 défilement horizontal à 375 px

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
