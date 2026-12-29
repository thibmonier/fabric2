# TASK-178: Maquette de la demande d'arbitrage et de la réponse du DP

## Métadonnées
- **ID**: TASK-178
- **US**: US-015
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-126
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Aucun écran dédié : produire dans le canvas le formulaire de demande (cause, deux options, échéance), l'arbitrage ouvert/tranché/en retard sur la fiche et la réponse du DP, en clair et en sombre ; PO ; export. Reprendre « Arbitrage demandé » de `fiche-projet.html` et le bloc de `accueil-directeur.html`.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/demande-arbitrage.html`
- `design/maquettes/demande-arbitrage-sombre.html`
- `project-management/backlog/user-stories/US-015-arbitrage.md`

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

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
