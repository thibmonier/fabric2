# TASK-497: Nuage : légende « 8 projets sur 12 » et liste des projets absents

## Métadonnées
- **ID**: TASK-497
- **US**: US-066
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. Le nuage ne place que les projets dont la marge et la dérive sont connues : la légende dit « 8 projets sur 12 », la liste sous le nuage nomme les absents et la raison (« marge non calculée », « dérive inconnue ») ; `GET /api/v1/bu/projets` expose `horsNuage` ; coûts masqués : aucune indication qui permettrait de déduire une marge. OpenAPI exporté.

## Fichiers à créer ou modifier

- `src/Statistiques/Application/ConsulterDashboardProjets/DashboardProjets.php`
- `src/Statistiques/Domain/PointMargeDerive.php`
- `templates/dashboard/projets.html.twig`
- `src/Statistiques/Presentation/Api/ProjetsBuApi.php`
- `docs/openapi.json`
- `tests/Unit/Statistiques/`

## Critères de validation

- [ ] CA-2 couvert écran et API
- [ ] aucune marge déductible quand les coûts sont masqués (testé)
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
