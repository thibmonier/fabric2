# TASK-216: Statut calculé (libellé et forme) sur la liste et la fiche

## Métadonnées
- **ID**: TASK-216
- **US**: US-016
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-210
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Colonne « Santé » de l'accueil CP et de la liste des projets, bandeau de la fiche : composant `Badge` (libellé + forme + couleur), tri de la liste, libellé « Aucune analyse du chef de projet » pour un rouge sans point.

## Fichiers à créer ou modifier

- `templates/projets/_indicateurs_liste.html.twig`
- `templates/projets/index.html.twig`
- `templates/projets/voir.html.twig`
- `templates/components/Badge.html.twig`
- `assets/styles/statut.css`

## Critères de validation

- [ ] conforme aux maquettes de la liste et de la fiche
- [ ] statut jamais porté par la seule couleur

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
