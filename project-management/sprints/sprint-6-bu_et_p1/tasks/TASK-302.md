# TASK-302: ProposerSynthese : fonction coupée, plafond et journal

## Métadonnées
- **ID**: TASK-302
- **US**: US-025
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-299, TASK-301
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

`ProposerSyntheseHandler` : `IA_ACTIVE=0` → `IaDesactivee` (503, CA-4), plus de 20 appels du jour pour le profil → `PlafondIaAtteint` (429, aucun appel envoyé, CA-5), journal `appel_ia` écrit sans contenu, résultat marqué « proposition, à valider », rien enregistré dans le point tant que le CP ne valide pas. Droit de saisir le point (`PROJET_SAISIR_POINT_HEBDO`). Horloge injectée.

## Fichiers à créer ou modifier

- `src/Projet/Application/ProposerSynthese/ProposerSyntheseHandler.php`
- `src/Projet/Application/ProposerSynthese/ProposerSynthese.php`
- `src/Projet/Domain/Ia/PlafondAppelsIa.php`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-1, CA-4 et CA-5 au niveau application
- [ ] plafond testé à 19, 20 et 21 appels

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
