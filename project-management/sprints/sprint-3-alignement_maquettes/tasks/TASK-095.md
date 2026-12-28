# TASK-095: Gabarit de la liste conforme à la maquette

## Métadonnées
- **ID**: TASK-095
- **US**: US-031
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-093
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Carte, tableau à colonnes fixes et défilement horizontal, sous-lignes, états vides (aucun projet, recherche sans résultat).

## Fichiers à créer ou modifier

- `templates/projets/index.html.twig`
- `assets/styles/`

## Critères de validation

- [ ] `data-projets` conservé

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
