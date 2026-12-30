# TASK-297: ADR-011 : synthèse IA, fournisseur, données envoyées et garde-fous

## Métadonnées
- **ID**: TASK-297
- **US**: US-025
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-247
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Fournisseur par défaut (D8) : API Anthropic, Messages API, modèle `claude-opus-5-6` configurable (`IA_MODELE`), SDK `anthropic-ai/sdk` si compatible. Données envoyées : niveaux et tendances par axe en toutes lettres, texte libre pseudonymisé (noms connus remplacés par leur code, suites de chiffres masquées), ni nom de projet ni client ni coût individuel (IAG-01, IAG-04, US-008). Garde-fous : `IA_ACTIVE`, plafond 20 appels par jour et par profil, journal sans contenu, un seul adaptateur actif (IAG-05, 06, 08). Réel seulement si `ANTHROPIC_API_KEY` existe. Fournisseur sans DPA : données fictives seulement (D8).

## Fichiers à créer ou modifier

- `docs/adr/ADR-011-synthese-ia.md`
- `project-management/architecture/security.md`
- `project-management/backlog/user-stories/US-025-synthese-ia-point-hebdo.md`

## Critères de validation

- [ ] ADR-011 au statut accepté
- [ ] liste exacte des champs envoyés validée par le PO
- [ ] variables d'environnement documentées, sans valeur

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
