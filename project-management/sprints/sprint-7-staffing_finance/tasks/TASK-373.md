# TASK-373: Écran « Finance » : tableau marge et facturation par projet

## Métadonnées
- **ID**: TASK-373
- **US**: US-048
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-372
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Tableau trié par marge perdue (colonne triable avec `ColonneTri`), total en en-tête, lien de chaque ligne vers la fiche projet, colonnes de marge absentes quand les coûts sont masqués, « avance » en texte et non en couleur seule, lisible à 375 px.

## Fichiers à créer ou modifier

- `templates/finance/_projets.html.twig`
- `templates/components/ColonneTri.html.twig`
- `assets/styles/finance.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre, mobile et marge masquée
- [ ] clavier et lecteur d'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
