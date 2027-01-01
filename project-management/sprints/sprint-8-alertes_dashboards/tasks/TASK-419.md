# TASK-419: Boutons, formulaire de report et onglet « Reportées »

## Métadonnées
- **ID**: TASK-419
- **US**: US-054
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4,5h
- **Temps passé**: 0h
- **Depends on**: TASK-413, TASK-417, TASK-416, TASK-402
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Liste `alertes`, détail `voir` et carte « Alertes » de l'accueil du chef de projet : « Accuser réception » (Turbo) et « Reporter » (formulaire Live Component, choix rapides et date libre, focus sur le résumé d'erreurs comme `DeclarationBesoin`) ; mentions d'état en texte ; onglet « Reportées ». Conforme à `alertes-report*.html`.

## Fichiers à créer ou modifier

- `templates/alertes/_alerte.html.twig`
- `templates/alertes/index.html.twig`
- `templates/alertes/voir.html.twig`
- `templates/accueil/chef_de_projet.html.twig`
- `src/Projet/Presentation/Web/ReportAlerte.php`
- `src/Projet/Presentation/Web/AlertesController.php`
- `assets/styles/alertes.css`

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
