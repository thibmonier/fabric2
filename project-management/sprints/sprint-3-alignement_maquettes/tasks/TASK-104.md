# TASK-104: Live Component unique pour la saisie de tous les lots

## Métadonnées
- **ID**: TASK-104
- **US**: US-033
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-103
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Description

Refonte de `SaisieResteAFaire` : une ligne par lot (dernière saisie, enregistré, nouvelle valeur, bouton), total retenu, même handler que l'API.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/SaisieResteAFaire.php`
- `templates/components/SaisieResteAFaire.html.twig`

## Critères de validation

- [ ] parité écran/API conservée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-3-alignement_maquettes. Commandes via Docker (`docker compose exec php …`).
