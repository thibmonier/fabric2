# TASK-203: Carte « Facturation en retard » alimentée

## Métadonnées
- **ID**: TASK-203
- **US**: US-039
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-201, TASK-202
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Remplacer la note « L'échéancier arrivera dans un prochain sprint » : montant, projet et jours de retard, état « Aucune facturation en retard » ; chargée uniquement pour le directeur.

## Fichiers à créer ou modifier

- `templates/accueil/directeur.html.twig`
- `src/Acces/Presentation/Web/AccueilController.php`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
