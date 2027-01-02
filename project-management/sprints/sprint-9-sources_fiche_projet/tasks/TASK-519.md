# TASK-519: EverwinSourceAdapter et analyseur du CSV d'Everwin (estimation provisoire)

## Métadonnées
- **ID**: TASK-519
- **US**: US-071
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-518
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord, sur la fixture fictive. Même démarche que l'US-067 : analyseur en flux, `EverwinSourceAdapter` implémentant `SourceAdapter`, correspondances et anomalies de l'US-004, rejeu sans doublon, source branchée sur le dépôt et sur l'API d'import, fraîcheur lue dans le fichier.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Csv/EverwinCsv.php`
- `src/Integration/Infrastructure/Everwin/EverwinSourceAdapter.php`
- `src/Integration/Application/DeposerFichierHandler.php`
- `tests/Unit/Integration/Infrastructure/Everwin/`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-4 au niveau application
- [ ] lot au format commun
- [ ] aucune donnée personnelle journalisée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
