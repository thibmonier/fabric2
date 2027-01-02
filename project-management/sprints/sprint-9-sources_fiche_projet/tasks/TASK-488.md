# TASK-488: Test paramétré de toutes les routes projet (404 hors périmètre) et garde d'architecture

## Métadonnées
- **ID**: TASK-488
- **US**: US-065
- **Type**: [TEST]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-487
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Un test d'intégration énumère toutes les routes portant `{id}` de projet (écran et API) depuis le routeur, et vérifie : chef de projet hors périmètre = 404, responsable = 200, directeur = 200 en lecture ; une route nouvelle sans cas de test fait échouer la suite. Test d'architecture dans `tests/Architecture` : `exigerVoir(` nu interdit dans `Presentation`. Behat : CA-1 à CA-5.

## Fichiers à créer ou modifier

- `tests/Integration/Projet/RoutesProjetHorsPerimetreTest.php`
- `tests/Architecture/`
- `features/acces/projets-hors-perimetre.feature`
- `tests/Behat/AccesContext.php`

## Critères de validation

- [ ] checklist DoD cochée
- [ ] `composer quality` vert dans Docker
- [ ] aucun `style=` dans templates/

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
