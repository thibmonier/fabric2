# TASK-530: Carte de confrontation par profil : graphique, tableau et « Comment lire »

## Métadonnées
- **ID**: TASK-530
- **US**: US-063
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 6h
- **Temps passé**: 0h
- **Depends on**: TASK-523, TASK-527, TASK-493
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Onglet Staffing du projet : remplacer les quatre tuiles globales par la carte de la maquette `staffing-projet-confrontation*` : trois tuiles (reste à faire, staffing prévu, écart), encadré « Comment lire la date de fin », graphique par profil (barres ferme, provisoire, repère du reste à faire ; composant `Graphique`, type à étendre si nécessaire), tableau « Confrontation par profil » (reste à faire, ferme, provisoire, prévu, écart, date de fin résultante, statut en texte), ligne « Non ventilé », états vides. Tableau équivalent lisible sans JavaScript, jamais la couleur seule.

## Fichiers à créer ou modifier

- `templates/projets/staffing.html.twig`
- `templates/projets/_confrontation.html.twig`
- `templates/components/Graphique.html.twig`
- `assets/controllers/graphique_options.js`
- `assets/styles/staffing.css`
- `src/Projet/Presentation/Web/SousEcransProjetController.php`

## Critères de validation

- [ ] conforme à `staffing-projet-confrontation*.html` (clair, sombre, mobile)
- [ ] texte en français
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
