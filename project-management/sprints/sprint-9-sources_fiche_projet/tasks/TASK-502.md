# TASK-502: Maquette de la liste des projets sous leur marge vendue et libellés de périmètre

## Métadonnées
- **ID**: TASK-502
- **US**: US-059
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Produire dans le canvas, dans la charte et les tokens : sur Finance, la liste des projets sous leur marge vendue (projet, marge vendue, marge à terminaison, écart en points, montant perdu, tri par montant) avec le libellé de périmètre « Tous les projets sous leur marge vendue » ; sur l'accueil du directeur, la tuile « Marge perdue » avec le libellé « Projets critiques » et le lien « Voir tous les projets sous leur marge vendue » ; état « aucun projet sous sa marge » ; coûts masqués ; clair, sombre, 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/dashboard-finance-projets-sous-marge.html`
- `design/maquettes/dashboard-finance-projets-sous-marge-sombre.html`
- `design/maquettes/accueil-directeur-marge-perdue.html`
- `design/maquettes/accueil-directeur-marge-perdue-sombre.html`
- `project-management/backlog/user-stories/US-059-accueil-directeur-dashboards.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile)
- [ ] écarts admis listés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
