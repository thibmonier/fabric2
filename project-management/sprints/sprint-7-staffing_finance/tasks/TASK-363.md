# TASK-363: Ligne « Besoin » et formulaire sur le staffing du projet

## Métadonnées
- **ID**: TASK-363
- **US**: US-047
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-358, TASK-361, TASK-362
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Sous-écran `/projets/{id}/staffing` (US-040) : tuiles « Besoin à couvrir », « Affecté » et « Besoin non couvert » selon `staffing-projet*.html`, tableau des besoins, formulaire de déclaration en Live Component (Symfony UX seulement). Une barre « Besoin » par profil sur la fiche si la maquette la montre.

## Fichiers à créer ou modifier

- `templates/projets/staffing.html.twig`
- `templates/projets/_staffing.html.twig`
- `src/Projet/Presentation/Web/DeclarationBesoin.php`
- `templates/components/DeclarationBesoin.html.twig`
- `assets/styles/staffing.css`

## Critères de validation

- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français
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
