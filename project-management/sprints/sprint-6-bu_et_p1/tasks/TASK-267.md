# TASK-267: Sous-écran « Arbitrage »

## Métadonnées
- **ID**: TASK-267
- **US**: US-040
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-262, TASK-261
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`DemandeArbitrage` dans `/projets/{id}/arbitrage` selon `arbitrage*.html` ; la fiche affiche seulement l'état de la demande et le lien. Le lien depuis « Décisions à prendre » du directeur reste valide.

## Fichiers à créer ou modifier

- `templates/projets/arbitrage.html.twig`
- `templates/components/DemandeArbitrage.html.twig`
- `assets/styles/arbitrage.css`
- `features/projet/arbitrage.feature`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] droits de demande et de réponse inchangés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
