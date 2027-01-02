# TASK-536: Bandeau de la coque et liste des sources : avertissement et dernière valeur

## Métadonnées
- **ID**: TASK-536
- **US**: US-068
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-533, TASK-534
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

`FraicheurSourcesExtension` et la coque affichent le bandeau commun quand au moins une source utilisée par l'écran est indisponible (libellé de la source et date de sa dernière valeur), la ligne de la liste des sources porte son état en texte ; l'état « Aucune donnée importée » renvoie vers Imports. Conforme à `source-indisponible*.html`.

## Fichiers à créer ou modifier

- `src/Shared/Presentation/FraicheurSourcesExtension.php`
- `src/Shared/Presentation/FraicheurSourceVue.php`
- `templates/components/Coque/Bandeau.html.twig`
- `templates/components/Coque/Fraicheur.html.twig`
- `assets/styles/coque.css`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-4 couverts côté écran
- [ ] conforme à la maquette claire, sombre et mobile
- [ ] texte en français

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
