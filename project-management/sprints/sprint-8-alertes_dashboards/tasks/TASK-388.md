# TASK-388: Quatre lectures de seuils à l'horloge injectée (fin de `now()`)

## Métadonnées
- **ID**: TASK-388
- **US**: US-053
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord : pour chaque lecture, un seuil dont `valide_depuis` est demain selon `Horloge` et hier selon le serveur. Remplacer `valide_depuis <= now()` par `valide_depuis <= :maintenant` (valeur de `Horloge`) dans `DbalFraicheurSources` (ligne 43), `DbalCiblesBuRepository` (25), `DbalSeuilsOccupationRepository` (25) et `DbalSeuilsRepository` (49), puis chercher tout autre `now()`, `CURRENT_DATE` ou `CURRENT_TIMESTAMP` de `src/`. Les suites qui figeaient le temps par contournement sont simplifiées.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Doctrine/DbalFraicheurSources.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalCiblesBuRepository.php`
- `src/Statistiques/Infrastructure/Doctrine/DbalSeuilsOccupationRepository.php`
- `src/Projet/Infrastructure/Doctrine/DbalSeuilsRepository.php`
- `tests/Integration/`

## Critères de validation

- [ ] CA-1 couvert pour les 4 lectures
- [ ] 0 `now()` restant dans `src/` (grep)
- [ ] aucune requête de plus

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
