# TASK-523: Maquette de la saisie du reste à faire par lot et par profil

## Métadonnées
- **ID**: TASK-523
- **US**: US-063
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

`staffing-projet-confrontation*` existe en clair, sombre et mobile ; `saisie-reste-a-faire*` saisit par lot. Produire dans le canvas, dans la charte et les tokens : saisie d'un lot ventilée par profil (une ligne par profil du référentiel, total du lot, « Non ventilé » hérité avec son avertissement), état après ventilation, erreurs par champ ; clair, sombre, 375 px. À valider par le PO. Vérifier aussi que la confrontation existante n'a pas d'état manquant (profil sans reste à faire, non ventilé) et les ajouter.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/saisie-reste-a-faire-profils.html`
- `design/maquettes/saisie-reste-a-faire-profils-sombre.html`
- `design/maquettes/saisie-reste-a-faire-profils-mobile.html`
- `design/maquettes/staffing-projet-confrontation-etats.html`
- `project-management/backlog/user-stories/US-063-confrontation-staffing-par-profil.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile)
- [ ] états de la confrontation listés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
