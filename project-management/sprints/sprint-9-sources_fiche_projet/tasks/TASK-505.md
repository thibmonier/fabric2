# TASK-505: Accueil : « Marge perdue » nommée par son périmètre avec lien ; Finance : liste sous marge vendue

## Métadonnées
- **ID**: TASK-505
- **US**: US-059
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-502, TASK-504
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Tuile « Marge perdue » de l'accueil du directeur : libellé « Projets critiques » (cumul de la règle unique) et lien vers Finance, section de la liste de tous les projets sous leur marge vendue, avec le filtre qui redonne le même chiffre ; Finance : tuile « Marge perdue » nommée « Tous les projets » et tableau de la liste triable. Chaque chiffre porte le libellé de son périmètre. Conforme à la maquette de l'US-059.

## Fichiers à créer ou modifier

- `templates/accueil/_kpi_derive_marge.html.twig`
- `templates/accueil/directeur.html.twig`
- `templates/finance/index.html.twig`
- `templates/finance/_projets_sous_marge.html.twig`
- `assets/styles/finance.css`

## Critères de validation

- [ ] CA-3 couvert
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

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
