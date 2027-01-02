# TASK-493: Brancher les cinq pages sur les onglets et retirer boutons et menu contextuel

## Métadonnées
- **ID**: TASK-493
- **US**: US-064
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-492
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

`voir`, `staffing`, `temps`, `point_hebdo`, `echeancier` : barre d'onglets et en-tête de projet communs ; suppression des boutons « Voir le détail des temps », « Staffing » et du menu contextuel remplacés ; reste à faire, notes et arbitrage restent des blocs de la Synthèse avec leurs liens ; menu latéral et liens de l'accueil alignés. Les attributs `data-*` des tests sont conservés.

## Fichiers à créer ou modifier

- `templates/projets/voir.html.twig`
- `templates/projets/staffing.html.twig`
- `templates/projets/temps.html.twig`
- `templates/projets/point_hebdo.html.twig`
- `templates/projets/echeancier.html.twig`
- `templates/components/Coque/Menu.html.twig`

## Critères de validation

- [ ] CA-4 couvert
- [ ] aucun bouton ni menu contextuel résiduel
- [ ] scénarios Behat de la fiche verts ou adaptés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
