# TASK-550: Adaptateur simulé déterministe, adaptateur réel derrière la clé, garde « aucun appel réel »

## Métadonnées
- **ID**: TASK-550
- **US**: US-070
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-548
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `AssistantRedactionSimule` produit une préparation déterministe à partir des sources reçues ; `FabriqueAssistantRedaction` choisit l'adaptateur réel seulement si la clé est présente ET la fonction activée ; en environnement de test, la construction d'un client HTTP réel échoue (test qui le prouve) ; la clé n'est jamais journalisée.

## Fichiers à créer ou modifier

- `src/Projet/Infrastructure/Ia/AssistantRedactionSimule.php`
- `src/Projet/Infrastructure/Ia/FabriqueAssistantRedaction.php`
- `src/Projet/Infrastructure/Ia/EnvironnementIa.php`
- `tests/Unit/Projet/Infrastructure/Ia/`
- `config/services_test.yaml`

## Critères de validation

- [ ] CA-3, CA-4 et CA-7 couverts
- [ ] aucun appel réel dans la suite (garde testée)
- [ ] clé absente des journaux

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
