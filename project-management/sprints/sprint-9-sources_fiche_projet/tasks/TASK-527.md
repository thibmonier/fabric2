# TASK-527: Commandes de saisie par profil, ConfronterStaffingHandler par profil et API

## Métadonnées
- **ID**: TASK-527
- **US**: US-063
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-526
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `SaisirResteAFaireHandler` accepte un profil du référentiel (422 par champ, profil inconnu ou jours négatifs) ; `ConfronterStaffingHandler` renvoie `ConfrontationStaffing` avec la liste des profils (reste à faire, ferme, provisoire, écart, date de fin) et le total ; `GET /api/v1/projets/{id}/staffing` expose `profils[]`, `POST` de saisie accepte `profil` ; mêmes handlers et voter que l'écran, 404 hors périmètre ; OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Projet/Application/ResteAFaire/SaisirResteAFaireHandler.php`
- `src/Projet/Application/ResteAFaire/SaisirResteAFaire.php`
- `src/Projet/Application/Staffing/ConfronterStaffingHandler.php`
- `src/Projet/Application/Staffing/ConfrontationStaffing.php`
- `src/Projet/Presentation/Api/`
- `docs/openapi.json`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-1, CA-2, CA-6 et CA-7 au niveau application
- [ ] parité API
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
