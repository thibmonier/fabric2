# TASK-480: Migrations appliquées automatiquement au démarrage de l'environnement local

## Métadonnées
- **ID**: TASK-480
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Le PO a eu une erreur SQL sur l'accueil du directeur : quatre migrations manquaient en local après un merge. Le service `web` de `compose.yaml` exécute `doctrine:migrations:migrate --no-interaction --allow-no-migration` (script `docker/entrypoint-dev.sh`) avant de lancer le serveur, après l'attente de la base ; même commande pour la base de test dans `Tools/preparer-bases-test.sh`. Un échec de migration arrête le conteneur avec un message clair. Aucun effet sur demo, qui migre déjà avant chaque déploiement. Le README explique le comportement et comment le désactiver (`MIGRATIONS_AUTO=0`).

## Fichiers à créer ou modifier

- `compose.yaml`
- `docker/entrypoint-dev.sh`
- `Tools/preparer-bases-test.sh`
- `Tools/verifier-migrations.php`
- `README.md`
- `Tools/tests/entrypoint-dev.test.sh`

## Critères de validation

- [ ] `docker compose up` après un merge applique les migrations manquantes (testé sur une base en retard)
- [ ] échec de migration visible, conteneur arrêté
- [ ] README à jour

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
