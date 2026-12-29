# TASK-221: Requête AlertesPrioritaires et explication

## Métadonnées
- **ID**: TASK-221
- **US**: US-017
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-210
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Les 5 alertes ouvertes les plus graves du périmètre du CP, triées par gravité puis ancienneté, avec le lien vers la liste complète ; `ExplicationAlerte` (règle, valeur, seuil, lien d'action par règle : saisie du reste à faire, échéancier, fiche, point hebdomadaire). Une seule requête SQL, périmètre par `PerimetreCourant`.

## Fichiers à créer ou modifier

- `src/Projet/Application/AlertesPrioritaires/`
- `src/Projet/Domain/ExplicationAlerte.php`
- `src/Projet/Domain/AlerteRepository.php`
- `src/Projet/Infrastructure/Doctrine/DbalAlerteRepository.php`

## Critères de validation

- [ ] CA-1 et CA-3 couverts
- [ ] tri testé sur 8 alertes

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
