# TASK-410: Bandeau « contrôle en retard » sur l'accueil de l'administrateur

## Métadonnées
- **ID**: TASK-410
- **US**: US-056
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-409, TASK-423
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

`accueil/administrateur.html.twig` : bandeau d'alerte (icône et texte, `role=alert`, jamais la couleur seule) « Aucun contrôle des alertes depuis 25 h » avec la date du dernier contrôle, absent sinon. Conforme à la maquette produite avec l'US-055.

## Fichiers à créer ou modifier

- `templates/accueil/administrateur.html.twig`
- `templates/components/Bandeau.html.twig`
- `src/Acces/Presentation/Web/AccueilController.php`
- `assets/styles/accueil.css`

## Critères de validation

- [ ] CA-2 et CA-3 côté écran
- [ ] conforme à la maquette claire et sombre
- [ ] rapport de comparaison joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
