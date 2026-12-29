# TASK-182: Formulaire DemandeArbitrage et arbitrage sur la fiche

## Métadonnées
- **ID**: TASK-182
- **US**: US-015
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-178, TASK-181
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Live Component de demande, messages par champ manquant, carte de l'arbitrage (statut en libellé) sur la fiche projet.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/DemandeArbitrage.php`
- `templates/components/DemandeArbitrage.html.twig`
- `assets/styles/arbitrage.css`

## Critères de validation

- [ ] conforme à la maquette

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
