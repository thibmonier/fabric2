# TASK-499: Action échue : ouvrir la note d'origine et le dire

## Métadonnées
- **ID**: TASK-499
- **US**: US-066
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `ActionsDeLaSemaineHandler` renvoie pour chaque action l'identifiant de sa note ; le lien de « À faire cette semaine » ouvre le fil de notes du projet ancré sur cette action (et non la fiche, où la carte des risques dit « Aucun risque majeur ouvert ») avec la mention « Action issue d'une note du 12/01 » ; une action issue d'un risque continue d'ouvrir le risque. Périmètre appliqué (404 hors périmètre).

## Fichiers à créer ou modifier

- `src/Projet/Application/ActionsSemaine/ActionsDeLaSemaineHandler.php`
- `src/Projet/Application/ActionsSemaine/ActionDeLaSemaine.php`
- `templates/accueil/chef_de_projet.html.twig`
- `templates/projets/notes.html.twig`
- `src/Projet/Presentation/Web/LienActionAlerteExtension.php`

## Critères de validation

- [ ] CA-5 couvert
- [ ] lien vers la note vérifié
- [ ] parité API de l'accueil

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
