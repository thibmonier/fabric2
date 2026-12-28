# TASK-083: Composant Coque:Entete (recherche, fraîcheur, thème segmenté, avatar)

## Métadonnées
- **ID**: TASK-083
- **US**: US-029
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-078
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Recherche GET vers /projets?q=, mention « Données fictives », sélecteur Clair/Sombre segmenté à icônes, avatar d'initiales, nom et rôle.

## Fichiers à créer ou modifier

- `templates/components/Coque/Entete.html.twig`
- `assets/styles/coque.css`

## Critères de validation

- [ ] en-tête conforme à la maquette

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
