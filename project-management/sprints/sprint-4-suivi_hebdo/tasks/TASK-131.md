# TASK-131: Correspondances : liste des identifiants inconnus avec « Rattacher »

## Métadonnées
- **ID**: TASK-131
- **US**: US-038
- **Type**: [FE-WEB]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: TASK-129
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Description

Liste des anomalies `identifiant_inconnu` avec un formulaire « Rattacher » par ligne (même commande `EnregistrerCorrespondance`) ; libellé « Objet de l'application » aligné avec son aide.

## Fichiers à créer ou modifier

- `templates/imports/correspondances.html.twig`
- `src/Integration/Presentation/Web/`
- `assets/styles/formulaire.css`

## Critères de validation

- [ ] la correspondance enregistrée résout l'anomalie
- [ ] libellés non décalés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-4-suivi_hebdo. Commandes via Docker (`docker compose exec php …`).
