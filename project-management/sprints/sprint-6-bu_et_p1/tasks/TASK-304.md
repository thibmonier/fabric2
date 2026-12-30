# TASK-304: Bouton Synthèse et bloc Proposition du point hebdomadaire

## Métadonnées
- **ID**: TASK-304
- **US**: US-025
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-298, TASK-302
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Dans le composant Live `PointHebdo` : action `proposerSynthese`, bloc « Proposition, à valider » éditable, « Utiliser cette proposition » copie le texte dans le champ de synthèse (CA-2 : enregistré avec l'auteur à la publication du point), message clair pour 429 et 503, bouton absent quand la fonction est coupée. Symfony UX seulement (Live Component, Stimulus si besoin).

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/PointHebdo.php`
- `templates/components/PointHebdo.html.twig`
- `assets/styles/point-hebdo.css`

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

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
