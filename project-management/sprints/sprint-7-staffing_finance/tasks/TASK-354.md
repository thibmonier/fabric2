# TASK-354: Écran « Staffing et ressources » : personnes à traiter, profils et actions attendues

## Métadonnées
- **ID**: TASK-354
- **US**: US-046
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-353
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Tableau « Personnes à traiter » (libre, sous-chargé, au-dessus de 100 %, taux par semaine, « Congés » sans motif), tableau « Les profils libres ne couvrent pas tous les besoins » (effectif, jours libres, besoins, écart signé) et liste en lecture seule des actions attendues (besoins non couverts et affectations provisoires à confirmer), sans boutons. Statut jamais porté par la seule couleur.

## Fichiers à créer ou modifier

- `templates/staffing/_personnes.html.twig`
- `templates/staffing/_profils.html.twig`
- `templates/staffing/_actions.html.twig`
- `assets/styles/staffing-bu.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] tableaux lisibles à 375 px
- [ ] clavier et lecteur d'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
