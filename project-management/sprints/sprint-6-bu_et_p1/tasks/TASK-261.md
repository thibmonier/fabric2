# TASK-261: Fiche projet réordonnée selon la maquette

## Métadonnées
- **ID**: TASK-261
- **US**: US-040
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-259, TASK-260
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`projets/voir.html.twig` : les 4 indicateurs, puis atterrissage et staffing, puis échéancier, calcul de marge et notes, dans l'ordre de `fiche-projet.html`. Les blocs « Reste à faire par lot », « Historique du reste à faire », « Demande d'arbitrage » et le détail du staffing sortent de la page : à leur place un résumé et un lien vers le sous-écran. Le bandeau, le badge de santé et le bouton du point hebdomadaire restent. Les `data-*` utilisés par les scénarios existants sont conservés ou migrés vers les sous-écrans.

## Fichiers à créer ou modifier

- `templates/projets/voir.html.twig`
- `templates/components/FicheIndicateurs.html.twig`
- `assets/styles/fiche-projet.css`
- `src/Projet/Presentation/Web/ProjetsController.php`

## Critères de validation

- [ ] conforme à `fiche-projet*.html`, clair, sombre et marge masquée
- [ ] texte en français
- [ ] 12 sections ramenées à celles de la maquette

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
