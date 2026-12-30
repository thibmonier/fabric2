# TASK-262: Contrôleur des sous-écrans de la fiche, droits et fil d'Ariane

## Métadonnées
- **ID**: TASK-262
- **US**: US-040
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-259
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Nouveau contrôleur (`ProjetsController` approche la limite des 200 lignes) avec les cinq routes, même `ProjetVoter` que l'API, 404 pour un projet hors périmètre, titre de page et lien « ← Retour à la fiche » communs (composant `Bandeau` ou `TitrePage` existant). Chaque route renvoie d'abord un gabarit vide testé (droits, 403 pour un CP hors périmètre).

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/SousEcransProjetController.php`
- `templates/projets/sous_ecran.html.twig`
- `tests/Integration/Projet/SousEcransDroitsTest.php`
- `config/routes.yaml`

## Critères de validation

- [ ] 5 routes protégées par le voter, testées (200, 403, 404)
- [ ] retour à la fiche sur chaque sous-écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
