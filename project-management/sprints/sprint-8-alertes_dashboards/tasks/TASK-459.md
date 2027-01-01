# TASK-459: Carte « Risques majeurs » et formulaire sur la fiche projet

## Métadonnées
- **ID**: TASK-459
- **US**: US-060
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4,5h
- **Temps passé**: 0h
- **Depends on**: TASK-453, TASK-456, TASK-458
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`projets/voir.html.twig` : carte « Risques majeurs » (au plus trois lignes, gravité en icône et texte, action échue marquée « ◆ Échue depuis … »), bouton « Déclarer un risque » désactivé à trois avec l'explication, formulaire en Live Component (Symfony UX seulement, focus sur le résumé d'erreurs), clôture avec confirmation et focus conservé. Conforme à `fiche-projet-risques*.html`.

## Fichiers à créer ou modifier

- `templates/projets/voir.html.twig`
- `templates/components/DeclarationRisque.html.twig`
- `src/Projet/Presentation/Web/DeclarationRisque.php`
- `src/Projet/Presentation/Web/ProjetsController.php`
- `assets/styles/risques.css`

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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
