# TASK-416: Commandes AccuserAlerte et ReporterAlerte, droit du chef de projet

## Métadonnées
- **ID**: TASK-416
- **US**: US-054
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-415
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `AccuserAlerteHandler` et `ReporterAlerteHandler` (horloge injectée, date validée, message par champ), droit `ALERTE_TRAITER` dans `ProjetVoter` (responsable du projet ; le directeur lit seulement), refus 403 hors périmètre (CA-6), pas d'IDOR (l'alerte est résolue par le projet autorisé). Levée du report à la demande (`DELETE`).

## Fichiers à créer ou modifier

- `src/Projet/Application/Alertes/AccuserAlerteHandler.php`
- `src/Projet/Application/Alertes/ReporterAlerteHandler.php`
- `src/Projet/Application/Alertes/LeverReportHandler.php`
- `src/Acces/Infrastructure/Security/ProjetVoter.php`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-1, CA-2, CA-5 et CA-6 au niveau application
- [ ] aucun IDOR (testé)
- [ ] message par champ

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
