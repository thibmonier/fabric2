# TASK-132: Date du dernier import pour l'en-tête

## Métadonnées
- **ID**: TASK-132
- **US**: US-038
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1h
- **Temps passé**: 0h
- **Depends on**: TASK-129
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Requête de lecture du dernier import terminé, exposée à `Coque:Entete` sans dépendance du module Acces vers Integration (port dans Shared).

## Fichiers à créer ou modifier

- `src/Shared/Application/`
- `src/Integration/Application/`
- `templates/components/Coque/Entete.html.twig`

## Critères de validation

- [ ] Deptrac vert
- [ ] « Données fictives » si aucun import

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
