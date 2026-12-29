# TASK-201: Maquette sombre de l'accueil du directeur et écarts admis

## Métadonnées
- **ID**: TASK-201
- **US**: US-039
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

`accueil-directeur.html` n'a pas de variante sombre (seule `accueil-directeur-arbitrage-sombre.html` existe). Produire dans le canvas la variante sombre complète (KPI dont « Facturation en retard », projets critiques, staffing et ressources, finance), dans la charte et les tokens de `theme.css` ; la faire valider par le PO, l'exporter ; consigner les écarts admis (cartes TACE, besoins non couverts et finance hors périmètre).

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/accueil-directeur-sombre.html`
- `project-management/backlog/user-stories/US-039-carte-facturation-en-retard.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copie HTML sombre versionnée
- [ ] écarts admis listés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
