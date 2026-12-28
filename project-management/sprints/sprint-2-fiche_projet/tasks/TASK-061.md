# TASK-061: Montants du projet et coût par profil

## Métadonnées
- **ID**: TASK-061
- **US**: US-008
- **Type**: [DB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-049
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Projet : montant du contrat, coût prévu, achats ; table `cout_profil` ; extension du format commun et du jeu fictif (un projet à 2 personnes, un sans montant).

## Fichiers à créer ou modifier

- `src/Projet/`
- `src/Finance/`
- `migrations/`
- `docs/format-commun.md`
- `fixtures/csv/`

## Critères de validation

- [ ] migration up/down/up
- [ ] jeu fictif importé sans anomalie

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
