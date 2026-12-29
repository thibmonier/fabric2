# TASK-133: En-tête, liste des projets et noms d'affichage

## Métadonnées
- **ID**: TASK-133
- **US**: US-038
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-132
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

En-tête : heure du dernier import, recherche absente pour l'administrateur. Liste : « Marge finale » sur une ligne (nowrap, sous-ligne), nom d'affichage d'un CP sans profil simulé.

## Fichiers à créer ou modifier

- `templates/components/Coque/Entete.html.twig`
- `templates/projets/_indicateurs_liste.html.twig`
- `assets/styles/liste-projets.css`

## Critères de validation

- [ ] colonne sur une ligne à 1280 px
- [ ] plus de code de compte affiché

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
