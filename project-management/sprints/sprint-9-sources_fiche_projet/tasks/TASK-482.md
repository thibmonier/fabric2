# TASK-482: Diagnostic des plantages FrankenPHP (code 139) : relevé automatique à l'arrêt

## Métadonnées
- **ID**: TASK-482
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Action 3 de la rétro du sprint 8. `Tools/releve-arret-web.sh` (lancé en arrière-plan par `docker compose up`, journal dans `var/arrets-web.log`) relève `docker inspect` (`ExitCode`, `OOMKilled`, `FinishedAt`) et `docker events` à chaque arrêt du conteneur `web` de dev ; essayer `ZEND_DONT_UNLOAD_MODULES=1` au premier arrêt suivant et comparer ; consigner la piste publique php/frankenphp #2986 (ICU, `intl`) comme non démontrée tant qu'aucun arrêt ne la confirme. Conclusion dans `diagnostic-139.md` : cause trouvée, ou trois arrêts relevés sans cause.

## Fichiers à créer ou modifier

- `Tools/releve-arret-web.sh`
- `compose.yaml`
- `var/arrets-web.log`
- `project-management/sprints/sprint-9-sources_fiche_projet/diagnostic-139.md`
- `README.md`

## Critères de validation

- [ ] cause des arrêts 139 consignée, ou 3 arrêts relevés sans cause écrits dans le rapport de mise à jour
- [ ] relevé automatique actif sans action manuelle
- [ ] script disponible dans le dépôt (il avait disparu du dossier de travail au sprint 8)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
