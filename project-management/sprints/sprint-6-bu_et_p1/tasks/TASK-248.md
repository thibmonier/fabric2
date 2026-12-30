# TASK-248: Outil de vérification mobile à 375 px, en clair et en sombre

## Métadonnées
- **ID**: TASK-248
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Navigateur sans fenêtre piloté en conteneur : Playwright (Chromium) dans l'image officielle `mcr.microsoft.com/playwright`, service Docker Compose à la demande (`profiles: [mobile]`), aucune dépendance dans `composer.json`. Le script ouvre l'application de démonstration (profils CP, directeur, administrateur), parcourt une liste d'écrans, à 375 px puis à 1 470 px, thème clair puis sombre : capture dans `var/mobile/`, échec si défilement horizontal de la page (`scrollWidth > clientWidth`), si un badge ou une carte déborde de son conteneur, ou si une cible tactile fait moins de 44 px. Remplace le navigateur de l'orchestrateur, qui ne se redimensionne pas et dont les iframes sont refusées par l'application (`X-Frame-Options`). Alternative écartée : Chrome sans fenêtre dans l'image PHP (plus lourd, aucun gain).

## Fichiers à créer ou modifier

- `Tools/verifier-mobile.mjs`
- `Tools/verifier-mobile.sh`
- `compose.yaml`
- `README.md`
- `project-management/definition-of-done.md`

## Critères de validation

- [x] `Tools/verifier-mobile.sh` produit les captures des 3 profils en 4 variantes (375 px / 1 470 px, clair / sombre)
- [x] échoue sur un défilement horizontal volontaire (essai de non-régression)
- [x] mode d'emploi dans le README

## Bloqueur

_Aucun bloqueur actuellement_

**Réalisé** : captures dans `var/mobile/` ; l'essai `--forcer-defilement` échoue (code 1). Exceptions de cibles tactiles documentées dans `Tools/verifier-mobile.mjs`. Non intégré à `composer quality` ni à la CI (≈ 90 s, image 1,5 Go, réseau) : à décider en rétro.

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
