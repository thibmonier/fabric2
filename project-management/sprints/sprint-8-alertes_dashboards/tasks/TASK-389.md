# TASK-389: Plafond de besoins par projet et ligne de `Marge.php` à 120 caractères

## Métadonnées
- **ID**: TASK-389
- **US**: US-053
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `DeclarerBesoinHandler` refuse au-delà de 20 besoins par projet (message par l'écran, 422 RFC 9457 par l'API), plafond lu dans `seuil` comme les autres bornes (audit de sécurité du sprint 7, constat 2). Couper la ligne de `Marge.php` qui dépasse 120 caractères (audit technique, constat 6).

## Fichiers à créer ou modifier

- `src/Projet/Application/Besoin/DeclarerBesoinHandler.php`
- `src/Projet/Domain/Besoin.php`
- `src/Projet/Presentation/Api/DeclarerBesoinProcessor.php`
- `src/Statistiques/Application/ChiffresBu/Indicateurs/Marge.php`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-2 couvert écran et API
- [ ] seuil lu en base
- [ ] ligne de `Marge.php` ≤ 120 caractères

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
