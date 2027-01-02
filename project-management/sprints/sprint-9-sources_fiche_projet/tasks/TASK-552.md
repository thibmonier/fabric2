# TASK-552: Écran « Préparer le point CP / DP » : éléments sourcés et validation

## Métadonnées
- **ID**: TASK-552
- **US**: US-070
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-546, TASK-551, TASK-493
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Live Component sur l'onglet Point hebdomadaire de la fiche (directeur et administrateur) : bouton, éléments avec lien vers leur note ou leur risque, mentions « Proposition de l'IA, non validée » et « Simulation », validation par le directeur, états « fonction coupée », « plafond atteint », nombre d'éléments écartés ; Symfony UX seulement, focus sur le résultat. Conforme à `preparation-point*.html`.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/PreparationPoint.php`
- `templates/projets/point_hebdo.html.twig`
- `templates/components/PreparationPoint.html.twig`
- `assets/styles/point-hebdomadaire.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français
- [ ] clavier et lecteur d'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
