# TASK-401: Texte de masquage limité aux lignes de coût

## Métadonnées
- **ID**: TASK-401
- **US**: US-051
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. « Les coûts sont réservés au directeur » ne s'affiche plus sous le CA produit (qui n'est pas un coût) mais sous les seules tuiles, colonnes et graphiques de coût et de marge, en gardant la décision de l'audit de sécurité du sprint 7 sur le masquage du CA produit telle que prise par le PO.

## Fichiers à créer ou modifier

- `templates/finance/index.html.twig`
- `src/Statistiques/Presentation/Web/FinanceVue.php`
- `src/Shared/Application/MasquageCouts.php`
- `tests/Unit/Statistiques/Presentation/`

## Critères de validation

- [ ] CA-5 couvert
- [ ] texte en français
- [ ] aucun chiffre déduit quand les coûts sont masqués

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
