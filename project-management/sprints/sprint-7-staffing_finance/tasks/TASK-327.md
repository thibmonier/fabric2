# TASK-327: Sous-lignes affichées sur les tuiles et le détail

## Métadonnées
- **ID**: TASK-327
- **US**: US-044
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: TASK-326
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

`ChiffresBu.html.twig` et le détail `bu/chiffre.html.twig` affichent la sous-ligne selon `chiffres-bu.html` ; texte pour lecteur d'écran, aucun style en ligne ; capture côte à côte avec la maquette jointe (`--maquette`).

## Fichiers à créer ou modifier

- `templates/components/ChiffresBu.html.twig`
- `templates/bu/chiffre.html.twig`
- `assets/styles/chiffres-bu.css`
- `src/Statistiques/Presentation/Web/ChiffreBuVue.php`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] rapport de comparaison joint
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
