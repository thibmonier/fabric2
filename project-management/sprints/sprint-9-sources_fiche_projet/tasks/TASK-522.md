# TASK-522: ADR-014 : reste à faire ventilé par profil et confrontation par profil

## Métadonnées
- **ID**: TASK-522
- **US**: US-063
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Décisions : saisie par lot ET profil (`reste_a_faire.profil_code` existe, nullable) ; dernière saisie de chaque couple (lot, profil) fait foi ; une saisie par profil sur un lot remplace la saisie sans profil du lot ; ligne « Non ventilé » pour l'historique sans profil, jamais répartie ; profil des affectations = `collaborateur.profil_code` ; écart et date de fin (`EcartStaffing`, `FinResultante`) calculés par profil puis pour le projet (somme des profils couverts et non ventilé) ; « non couvert » sans extrapolation. Alternatives écartées : répartition au prorata des affectations, profil unique par lot. À valider avec le PO.

## Fichiers à créer ou modifier

- `docs/adr/ADR-014-reste-a-faire-par-profil.md`
- `docs/adr/ADR-012-ecrans-staffing-finance.md`
- `project-management/backlog/user-stories/US-063-confrontation-staffing-par-profil.md`
- `project-management/backlog/user-stories/US-061-staffing-prevu-reste-a-faire.md`

## Critères de validation

- [ ] ADR-014 au statut accepté
- [ ] règle de ventilation validée par le PO

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
