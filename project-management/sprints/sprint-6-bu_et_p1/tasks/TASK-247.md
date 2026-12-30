# TASK-247: Dépendances des connecteurs : http-client, scheduler, SDK Anthropic

## Métadonnées
- **ID**: TASK-247
- **US**: - (transverse)
- **Type**: [OPS]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Un seul lot `composer require` avant les lanes, pour que `composer.lock` ne soit modifié que là : `symfony/http-client` et `symfony/scheduler` (US-024), `anthropic-ai/sdk` et `guzzlehttp/guzzle:^7` (US-025, le SDK découvre un client PSR-18). Vérifier la compatibilité avec la plateforme `php 8.6.1` fixée dans `composer.json`, lancer `composer audit`, épingler les versions, relancer `deptrac` et `lint:container`. Si le SDK refuse PHP 8.6 : se rabattre sur `symfony/http-client` seul pour l'IA (même port) et le consigner dans l'ADR-011.

## Fichiers à créer ou modifier

- `composer.json`
- `composer.lock`
- `config/bundles.php`
- `config/packages/framework.yaml`

## Critères de validation

- [ ] `composer audit` sans vulnérabilité connue
- [ ] `composer quality` vert, aucune autre dépendance ajoutée
- [ ] versions épinglées, choix SDK ou client HTTP consigné

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
