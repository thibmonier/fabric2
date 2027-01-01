# TASK-390: Écran Imports : confirmation et état « en cours » du lancement Float

## Métadonnées
- **ID**: TASK-390
- **US**: US-053
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-378
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Audit UX du sprint 7, constat 12. Le bouton « Lancer l'import Float » passe à « En cours » (désactivé, `aria-busy`), un message `role=status` confirme le lancement avec un lien vers le suivi, l'état se met à jour par Turbo sans recharger (Symfony UX, aucun JavaScript maison). Comparaison à `imports-float*.html` jointe.

## Fichiers à créer ou modifier

- `templates/imports/index.html.twig`
- `templates/components/BadgeImport.html.twig`
- `src/Integration/Presentation/Web/ImportsController.php`
- `assets/styles/imports.css`

## Critères de validation

- [ ] CA-3 couvert
- [ ] conforme à la maquette claire et sombre
- [ ] rapport de comparaison joint

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
