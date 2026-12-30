# TASK-278: Bloc « Chiffres de la BU » de l'accueil du directeur

## Métadonnées
- **ID**: TASK-278
- **US**: US-020
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-270, TASK-275, TASK-258
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Composant `ChiffresBu` (tuiles `CarteKpi` avec cible, `Badge` « sous la cible de 85 % », état « Non disponible » et fraîcheur de la source) inséré dans `accueil/directeur.html.twig` selon la maquette ; chargé uniquement pour le directeur. Dépend d'US-041 : même gabarit et même `kpi.css`, fusionnés dans cet ordre.

## Fichiers à créer ou modifier

- `templates/accueil/directeur.html.twig`
- `templates/components/ChiffresBu.html.twig`
- `src/Acces/Presentation/Web/AccueilController.php`
- `assets/styles/accueil.css`
- `assets/styles/kpi.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] statut jamais porté par la seule couleur

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
