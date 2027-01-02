# TASK-546: Maquettes de la préparation du point CP / DP

## Métadonnées
- **ID**: TASK-546
- **US**: US-070
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Produire dans le canvas, dans la charte et les tokens : bouton « Préparer le point » du directeur (fiche projet, onglet Point hebdomadaire), éléments proposés (type, texte, lien vers sa note ou son risque, jamais d'élément sans source), mention « Proposition de l'IA, non validée » et « Simulation », validation par le directeur, états « fonction coupée », « plafond atteint », « éléments écartés » ; clair, sombre, 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/preparation-point.html`
- `design/maquettes/preparation-point-sombre.html`
- `design/maquettes/preparation-point-mobile.html`
- `design/maquettes/preparation-point-etats.html`
- `project-management/backlog/user-stories/US-070-preparation-point-cp-dp-ia.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile, états)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
