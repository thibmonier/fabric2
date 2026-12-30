# TASK-285: Mention de fraîcheur par source sur les écrans de chiffres

## Métadonnées
- **ID**: TASK-285
- **US**: US-023
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-282, TASK-283, TASK-269, TASK-278
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Composant `Fraicheur` + fonction Twig `fraicheur_sources()` (modèle : `DernierImportExtension`) affichés sous le titre des accueils CP et directeur, de la liste et de la fiche projet. Placé en dernier de la lane C, après les fusions des lanes A et B, pour ne pas toucher aux mêmes gabarits en parallèle. Une seule liste de sources par écran, tenue à un seul endroit.

## Fichiers à créer ou modifier

- `src/Shared/Presentation/FraicheurSourcesExtension.php`
- `templates/components/Fraicheur.html.twig`
- `templates/accueil/`
- `templates/projets/index.html.twig`
- `templates/projets/voir.html.twig`
- `assets/styles/fraicheur.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] « aucun import » et « ancien » avec libellé
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
