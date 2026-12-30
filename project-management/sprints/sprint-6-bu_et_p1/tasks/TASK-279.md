# TASK-279: Détail d'un chiffre : tendance sur 6 mois et formule

## Métadonnées
- **ID**: TASK-279
- **US**: US-020
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-270, TASK-275, TASK-278
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Route `/bu/chiffres/{indicateur}` (liste fermée d'indicateurs, 404 sinon) : `Graphique` en lignes (6 mois, cible en série pointillée), tableau de données, formule en toutes lettres ; lien depuis chaque tuile.

## Fichiers à créer ou modifier

- `src/Statistiques/Presentation/Web/ChiffresBuController.php`
- `templates/bu/chiffre.html.twig`
- `assets/styles/chiffres-bu.css`
- `assets/styles/graphique.css`

## Critères de validation

- [ ] conforme à la maquette claire et sombre
- [ ] tableau lisible sans JavaScript
- [ ] accès refusé au CP

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
