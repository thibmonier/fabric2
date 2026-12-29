# TASK-233: Colonne « Ce qui est attendu de vous » et ligne « À surveiller »

## Métadonnées
- **ID**: TASK-233
- **US**: US-018
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-232
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Alimenter la colonne vide du tableau Projets et la ligne de synthèse « À surveiller : … » à partir de `DecisionsAPrendre` et du statut calculé.

## Fichiers à créer ou modifier

- `templates/accueil/directeur.html.twig`
- `templates/projets/_indicateurs_liste.html.twig`

## Critères de validation

- [ ] conforme à la maquette
- [ ] aucun `style=`

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
