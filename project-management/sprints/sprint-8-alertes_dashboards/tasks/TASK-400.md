# TASK-400: Poids des clients : barres à l'échelle de 100 %

## Métadonnées
- **ID**: TASK-400
- **US**: US-051
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. Les barres de « Poids des clients » sont relatives à la première ; les rapporter à 100 % de l'activité (la largeur de la première vaut sa part), sans `style=` (classes sur un jeu de paliers ou attribut `data-` lu par le CSS existant). Texte et pourcentage inchangés.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/PoidsClients.php`
- `src/Statistiques/Presentation/Web/FinanceVue.php`
- `templates/finance/index.html.twig`
- `assets/styles/finance.css`

## Critères de validation

- [ ] CA-4 couvert
- [ ] aucun `style=`
- [ ] conforme à `dashboard-finance*.html`

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
