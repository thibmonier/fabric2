# TASK-300: Pseudonymisation et construction de la consigne

## Métadonnées
- **ID**: TASK-300
- **US**: US-025
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-297
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Test rouge d'abord. Domaine pur : `Pseudonymiseur` (noms des personnes connues du projet et du point remplacés par leur code, suites de chiffres masquées), `ConsigneSynthese` construite à partir d'un point (niveaux, tendances, justification, cause) sans chiffre ni nom de projet (CA-3). Limite assumée : un nom absent du référentiel n'est pas détecté (`shortcut:` documenté, relu par le CP avant validation).

## Fichiers à créer ou modifier

- `src/Projet/Domain/Ia/Pseudonymiseur.php`
- `src/Projet/Domain/Ia/ConsigneSynthese.php`
- `tests/Unit/Projet/Domain/Ia/`

## Critères de validation

- [ ] CA-3 couvert (aucun nom, aucun chiffre dans le texte envoyé)
- [ ] testé à 100 %

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
