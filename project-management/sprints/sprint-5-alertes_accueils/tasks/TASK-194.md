# TASK-194: Alias des dépôts par #[AsAlias]

## Métadonnées
- **ID**: TASK-194
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Une vingtaine de lignes `Port: '@Adaptateur'` de `config/services.yaml` (ports du Domain, exclu de l'autowiring) passent en attribut `#[AsAlias(Port::class)]` sur chaque adaptateur d'Infrastructure ; le fichier ne garde que les paramètres et services à arguments. Vérifier qu'aucun port n'a deux implémentations et que `lint:container` reste vert.

## Fichiers à créer ou modifier

- `config/services.yaml`
- `src/Projet/Infrastructure/Doctrine/`
- `src/Statistiques/Infrastructure/Doctrine/`
- `src/Integration/Infrastructure/`
- `src/Acces/Infrastructure/`
- `src/Shared/Infrastructure/`

## Critères de validation

- [ ] `config/services.yaml` ne liste plus de port du Domain
- [ ] `bin/console lint:container` et `debug:container` identiques avant/après
- [ ] une nouvelle implémentation de port n'édite plus ce fichier

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-5-alertes_accueils. Commandes via Docker (`docker compose exec php …`).
