# TASK-513: Brancher la source « float-people » : dépôt, rejeu, fraîcheur, API

## Métadonnées
- **ID**: TASK-513
- **US**: US-067
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-512
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `DeposerFichierHandler` et `ImportApi` acceptent la source `float-people` (même voter `DroitImporter`, RFC 9457) ; `ImporterLotHandler` rejoue sans doublon (clé naturelle personne, projet, jour) ; la fraîcheur de la source prend la date d'export du préambule ; le fichier est supprimé après import ; `FLOAT_ACTIF` reste désactivé et l'import quotidien de 06:00 de l'API est désactivé tant qu'il n'y a pas de jeton (comportement documenté).

## Fichiers à créer ou modifier

- `src/Integration/Application/DeposerFichierHandler.php`
- `src/Integration/Application/ImporterLotHandler.php`
- `src/Integration/Presentation/Api/DeposerImportProcessor.php`
- `src/Integration/Infrastructure/Doctrine/DbalFraicheurSources.php`
- `src/Integration/Infrastructure/Scheduler/PlanningImports.php`
- `config/services.yaml`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-6 couvert
- [ ] fraîcheur = date d'export
- [ ] parité écran / API
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
