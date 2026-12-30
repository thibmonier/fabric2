# TASK-298: Maquette du bouton Synthèse et du bloc Proposition

## Métadonnées
- **ID**: TASK-298
- **US**: US-025
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`point-hebdomadaire*.html` n'ont pas la fonction. Produire dans le canvas, en clair, en sombre et à 375 px (`point-hebdomadaire-mobile.html`) : bouton « Proposer une synthèse », bloc « Proposition, à valider » éditable avec « Utiliser cette proposition » et « Ignorer », états chargement, plafond atteint, fournisseur indisponible ; fonction coupée = bouton absent. PO ; export.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/point-hebdomadaire-synthese.html`
- `design/maquettes/point-hebdomadaire-synthese-sombre.html`
- `design/maquettes/point-hebdomadaire-synthese-mobile.html`
- `project-management/backlog/user-stories/US-025-synthese-ia-point-hebdo.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
