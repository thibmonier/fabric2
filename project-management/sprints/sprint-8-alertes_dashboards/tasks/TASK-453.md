# TASK-453: Maquettes des risques majeurs et des actions échues du point hebdomadaire

## Métadonnées
- **ID**: TASK-453
- **US**: US-060
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Produire dans le canvas, dans la charte et les tokens : carte « Risques majeurs » de la fiche projet (jusqu'à trois lignes avec gravité en texte et icône, action, responsable, échéance, « Échue depuis … »), état 3 sur 3 (bouton « Déclarer » désactivé avec l'explication), formulaire de déclaration, confirmation de clôture, et bandeau « Actions de risque échues » en tête du point hebdomadaire ; clair, sombre et 375 px. À valider par le PO.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/fiche-projet-risques.html`
- `design/maquettes/fiche-projet-risques-sombre.html`
- `design/maquettes/fiche-projet-risques-mobile.html`
- `design/maquettes/point-hebdomadaire-risques-echus.html`
- `design/maquettes/point-hebdomadaire-risques-echus-sombre.html`
- `project-management/backlog/user-stories/US-060-risques-majeurs.md`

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

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
