# TASK-275: Requête ChiffresBu, droits du directeur et masquage des coûts

## Métadonnées
- **ID**: TASK-275
- **US**: US-020
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-274
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`ChiffresBuHandler` (mois courant, tendance, niveau face à la cible, fraîcheur de la source) ; `BuVoter` (`BU_VOIR_CHIFFRES`, directeur et administrateur ; refus du CP) ; marge et CA produit masqués selon `MasquageCouts` (US-008) ; horloge injectée.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ChiffresBu/ChiffresBuHandler.php`
- `src/Statistiques/Application/ChiffresBu/ChiffresBu.php`
- `src/Acces/Infrastructure/Security/BuVoter.php`
- `tests/Unit/Statistiques/Application/`

## Critères de validation

- [ ] CA-1, CA-2, CA-4 et CA-5 au niveau application
- [ ] marge absente quand les coûts sont masqués

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
