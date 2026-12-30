# TASK-263: Sous-écran « Reste à faire » et son historique

## Métadonnées
- **ID**: TASK-263
- **US**: US-040
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-262, TASK-261
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Déplacer `SaisieResteAFaire` et `_historique.html.twig` (cadre Turbo `historique-lot`) dans `/projets/{id}/reste-a-faire`, au plus près de `saisie-reste-a-faire(-sombre).html`. Adapter les scénarios existants de `features/projet/reste-a-faire.feature` (URL, pas la logique).

## Fichiers à créer ou modifier

- `templates/projets/reste_a_faire.html.twig`
- `templates/projets/_historique.html.twig`
- `templates/components/SaisieResteAFaire.html.twig`
- `assets/styles/saisie-raf.css`
- `features/projet/reste-a-faire.feature`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] saisie et historique inchangés fonctionnellement
- [ ] clavier et lecteur d'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
