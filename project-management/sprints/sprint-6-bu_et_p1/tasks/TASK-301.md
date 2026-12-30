# TASK-301: Port AssistantRedaction, adaptateur simulé et adaptateur Anthropic

## Métadonnées
- **ID**: TASK-301
- **US**: US-025
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-247, TASK-300
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Port `AssistantRedaction` (Projet/Domain/Ia) ; `AssistantRedactionSimule` (texte déterministe, utilisé en dev, test et demo) ; `AssistantRedactionAnthropic` (SDK `anthropic-ai/sdk`, `messages->create`, `maxTokens` borné, délai de 20 s, `maxRetries: 1`, erreurs du SDK converties en `FournisseurIndisponible` sans le contenu ni la clé dans les journaux). Un seul adaptateur actif (IAG-08) : réel si `IA_ACTIVE=1` et `ANTHROPIC_API_KEY` non vide, simulé si `IA_ACTIVE=1` sans clé ; clé lue en environnement seulement.

## Fichiers à créer ou modifier

- `src/Projet/Domain/Ia/AssistantRedaction.php`
- `src/Projet/Infrastructure/Ia/AssistantRedactionSimule.php`
- `src/Projet/Infrastructure/Ia/AssistantRedactionAnthropic.php`
- `config/services.yaml`
- `README.md`
- `tests/Unit/Projet/Infrastructure/Ia/`

## Critères de validation

- [ ] choix réel/simulé testé par configuration
- [ ] aucune requête réseau réelle en test
- [ ] aucun secret dans le dépôt

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
