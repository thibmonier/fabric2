# TASK-525: Domaine : reste à faire par profil, dernière saisie par couple et confrontation par profil

## Métadonnées
- **ID**: TASK-525
- **US**: US-063
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-522
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `ResteAFaireParProfil` (dernière saisie de chaque couple lot, profil ; une saisie avec profil remplace la saisie sans profil du lot ; « non ventilé » isolé) et `ConfrontationParProfil` (réutilise `EcartStaffing` et `FinResultante` pour chaque profil, total du projet, profil sans reste à faire = `null`, jamais zéro). Tests paramétrés aux bornes (cumul exact, juste insuffisant, aucun profil, non ventilé seul).

## Fichiers à créer ou modifier

- `src/Projet/Domain/ResteAFaireParProfil.php`
- `src/Projet/Domain/ConfrontationParProfil.php`
- `src/Projet/Domain/EcartStaffing.php`
- `src/Projet/Domain/FinResultante.php`
- `tests/Unit/Projet/Domain/`

## Critères de validation

- [ ] CA-2, CA-3, CA-4 et CA-5 au niveau domaine
- [ ] formules testées à 100 %
- [ ] Infection sur `src/Projet/Domain` (MSI ≥ 80 %)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
