# TASK-360: Domaine Besoin et DeclarerBesoin (validation, droits)

## Métadonnées
- **ID**: TASK-360
- **US**: US-047
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-359
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. `Besoin` (profil, jours par semaine, période, certitude obligatoires, fin ≥ début), `DeclarerBesoinHandler` (droit : responsable du projet par `ProjetVoter`, CA-3), `BesoinRepository` (port) et `DbalBesoinRepository`, `ListerBesoins`. Horloge injectée ; un nom d'auteur jamais stocké en clair (code du compte).

## Fichiers à créer ou modifier

- `src/Projet/Domain/Besoin.php`
- `src/Projet/Domain/BesoinRepository.php`
- `src/Projet/Application/DeclarerBesoin/DeclarerBesoinHandler.php`
- `src/Projet/Application/ListerBesoins/ListerBesoins.php`
- `src/Projet/Infrastructure/Doctrine/DbalBesoinRepository.php`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-1, CA-2 et CA-3 au niveau application
- [ ] champs obligatoires refusés avec message par champ

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
