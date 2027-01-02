# TASK-528: Saisie du reste à faire par lot et par profil

## Métadonnées
- **ID**: TASK-528
- **US**: US-063
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-523, TASK-527
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

`SaisieResteAFaire` (Live Component) et `LigneSaisie` : une ligne par profil du référentiel pour le lot ouvert, total du lot, ligne « Non ventilé » avec son avertissement, historique par profil, focus sur le résumé d'erreurs (Symfony UX seulement, aucun JavaScript maison). Conforme à `saisie-reste-a-faire-profils*.html`. À faire avant les onglets : ne touche pas à `staffing.html.twig`.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/SaisieResteAFaire.php`
- `src/Projet/Presentation/Web/LigneSaisie.php`
- `templates/projets/reste_a_faire.html.twig`
- `templates/components/SaisieResteAFaire.html.twig`
- `assets/styles/reste-a-faire.css`

## Critères de validation

- [ ] CA-1, CA-4 et CA-7 couverts côté écran
- [ ] conforme à la maquette claire, sombre et mobile
- [ ] clavier et lecteur d'écran

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
