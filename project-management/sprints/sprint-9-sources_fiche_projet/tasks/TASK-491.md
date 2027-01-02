# TASK-491: Modèle des onglets du projet et routes de chaque onglet

## Métadonnées
- **ID**: TASK-491
- **US**: US-064
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-487
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `OngletProjet` (enum Presentation : synthese, staffing, temps, point-hebdomadaire, echeancier) avec libellé, route et onglet actif déduit de la route ; cinq routes `/projets/{id}`, `/staffing`, `/temps`, `/point-hebdomadaire`, `/echeancier` ; les anciennes adresses du point hebdomadaire et de l'échéancier redirigent (301) ; le fil d'Ariane nomme l'onglet.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/OngletProjet.php`
- `src/Projet/Presentation/Web/ProjetsController.php`
- `src/Projet/Presentation/Web/SousEcransProjetController.php`
- `templates/components/Coque/FilAriane.html.twig`
- `tests/Unit/Projet/Presentation/`

## Critères de validation

- [ ] CA-2 et CA-4 au niveau routage
- [ ] anciennes adresses redirigées
- [ ] onglet actif testé pour chaque route

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
