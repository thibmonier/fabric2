# TASK-426: Cartes « Aucune alerte » des accueils : échéances et dernier contrôle

## Métadonnées
- **ID**: TASK-426
- **US**: US-055
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-423, TASK-424
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`accueil/chef_de_projet.html.twig` (carte « Alertes », état vide) et `accueil/directeur.html.twig` : liste des échéances avec date, projet et type en texte, ligne « Dernier contrôle des alertes : … » (ou « Aucun contrôle des alertes enregistré »), sans laisser d'espace vide. Conforme à la maquette de l'US-055.

## Fichiers à créer ou modifier

- `templates/accueil/chef_de_projet.html.twig`
- `templates/accueil/directeur.html.twig`
- `templates/accueil/_echeances.html.twig`
- `src/Acces/Presentation/Web/AccueilController.php`
- `assets/styles/accueil.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
