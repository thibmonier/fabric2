# TASK-492: Composant Onglets : barre commune, navigation clavier, Turbo

## Métadonnées
- **ID**: TASK-492
- **US**: US-064
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-490, TASK-491
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Composant Twig `Onglets` (élément `nav` étiqueté, liens, `aria-current="page"`, flèches gauche et droite par un contrôleur Stimulus existant ou minimal, aucune bibliothèque) ; Turbo Frame sur le contenu de l'onglet pour garder l'en-tête du projet ; zone défilante à 375 px, onglet courant amené dans la vue. Aucun `style=`. Conforme à `fiche-projet*.html` et aux nouvelles maquettes.

## Fichiers à créer ou modifier

- `templates/components/Onglets.html.twig`
- `templates/projets/_entete_projet.html.twig`
- `assets/controllers/onglets_controller.js`
- `assets/styles/onglets.css`
- `tests/Js/`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-5 couverts
- [ ] conforme à la maquette claire, sombre et mobile
- [ ] axe-core sans violation

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
