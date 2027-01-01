# TASK-450: Tuiles de l'accueil du directeur : lien vers leur dashboard

## Métadonnées
- **ID**: TASK-450
- **US**: US-059
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-449, TASK-445
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Chaque tuile de l'accueil renvoie à son dashboard avec le filtre qui redonne le même chiffre (CA-3) ; libellés alignés sur ceux du dashboard (suite de l'US-053 pour l'intercontrat) ; aucun changement de mise en page. Comparaison à `accueil-directeur*.html` jointe.

## Fichiers à créer ou modifier

- `templates/accueil/directeur.html.twig`
- `templates/accueil/_kpi_derive_marge.html.twig`
- `templates/accueil/_kpi_intercontrat.html.twig`
- `templates/components/CarteKpi.html.twig`
- `assets/styles/accueil.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] liens vérifiés avec leur filtre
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
