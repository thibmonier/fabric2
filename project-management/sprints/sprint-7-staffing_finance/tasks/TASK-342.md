# TASK-342: Commande `app:verifier-connecteurs` (sonde en lecture seule)

## Métadonnées
- **ID**: TASK-342
- **US**: US-043
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-339
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord (MockHttpClient). Commande réservée à l'exploitation : pour Float, un seul GET d'une page minimale via `ClientGetSeulement` ; pour Anthropic, un seul appel `messages` avec un texte fictif et `maxTokens` très bas ; sortie « joignable », « refusé (401) », « injoignable » ou « non configuré » (aucun appel dans ce cas), durée, jamais le jeton, la clé ni le corps des réponses. Aucune écriture en base. À lancer sur demo par le PO ou l'orchestrateur.

## Fichiers à créer ou modifier

- `src/Integration/Presentation/Cli/VerifierConnecteursCommand.php`
- `src/Integration/Infrastructure/Float/ClientGetSeulement.php`
- `src/Projet/Infrastructure/Ia/AssistantRedactionAnthropic.php`
- `config/services.yaml`
- `tests/Unit/Integration/Presentation/Cli/`
- `README.md`

## Critères de validation

- [ ] CA-3 et CA-4 couverts (aucun appel quand non configuré)
- [ ] aucun secret en sortie (testé)
- [ ] aucune requête réseau réelle en test

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
