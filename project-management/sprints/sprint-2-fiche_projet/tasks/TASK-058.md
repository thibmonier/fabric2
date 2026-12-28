# TASK-058: Live Component de saisie du reste à faire

## Métadonnées
- **ID**: TASK-058
- **US**: US-007
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-056
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Installation de `symfony/ux-live-component` ; composant `SaisieResteAFaire` et historique du lot (plus récent en premier). Clavier, message d'erreur sur le champ.

## Fichiers à créer ou modifier

- `composer.json`
- `src/Projet/Presentation/Web/`
- `templates/components/`

## Critères de validation

- [ ] CA-2 à l'écran
- [ ] axe-core sans erreur

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-2-fiche_projet. Commandes via Docker (`docker compose exec php …`).
