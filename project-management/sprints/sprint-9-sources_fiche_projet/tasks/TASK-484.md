# TASK-484: Vérification mobile des écrans livrés (375 px, clair et sombre)

## Métadonnées
- **ID**: TASK-484
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-532, TASK-495, TASK-501, TASK-517, TASK-538, TASK-545, TASK-554, TASK-507
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

`Tools/verifier-mobile.sh` sur tous les écrans livrés ou modifiés : fiche projet et ses cinq onglets, saisie du reste à faire par profil, confrontation par profil, Imports (carte Float CSV), écarts entre sources, bandeau de source indisponible, préparation du point CP / DP, Finance (liste sous marge vendue), accueil du directeur, dashboard Projets, Temps. Corriger ou consigner chaque défaut avec la décision du PO.

## Fichiers à créer ou modifier

- `var/mobile/`
- `project-management/sprints/sprint-9-sources_fiche_projet/verification-mobile.md`
- `assets/styles/`

## Critères de validation

- [ ] 0 défilement horizontal de page à 375 px, en clair et en sombre
- [ ] captures jointes à la revue
- [ ] défauts restants listés avec décision du PO

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
