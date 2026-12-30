# TASK-282: Maquette de la mention de fraîcheur par source

## Métadonnées
- **ID**: TASK-282
- **US**: US-023
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Les maquettes n'ont que la mention globale de l'en-tête (« Données fictives · import du 18/01 à 06:00 »). Produire dans le canvas, en clair, en sombre et à 375 px : la ligne « Everwin : import du … · Float : aucun import » sous le titre des écrans de chiffres, l'état « ancien » (libellé et forme, pas la couleur seule) et « aucun import ». PO ; export.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/fraicheur-sources.html`
- `design/maquettes/fraicheur-sources-sombre.html`
- `project-management/backlog/user-stories/US-023-fraicheur-donnees.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
