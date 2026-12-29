# TASK-232: Bloc Décisions à prendre de l'accueil du directeur

## Métadonnées
- **ID**: TASK-232
- **US**: US-018
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-229, TASK-230, TASK-216, TASK-203
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Composant `DecisionsAPrendre` : une carte par projet critique (dérive, cause, options, échéance, bouton « Arbitrer », « Décider » ou « Demander l'analyse ») fusionné avec le bloc « Décisions attendues » existant (`ReponseArbitrage`) ; titre « N projets … demandent votre intervention ».

## Fichiers à créer ou modifier

- `templates/accueil/directeur.html.twig`
- `templates/components/DecisionsAPrendre.html.twig`
- `src/Acces/Presentation/Web/AccueilController.php`
- `assets/styles/arbitrage.css`
- `assets/styles/accueil.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] accès à la réponse au clavier

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
