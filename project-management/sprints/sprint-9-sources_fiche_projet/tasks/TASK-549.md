# TASK-549: PreparerPointCpDpHandler : collecte, pseudonymisation, appel et validation

## Métadonnées
- **ID**: TASK-549
- **US**: US-070
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: TASK-548
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `PreparerPointCpDpHandler` collecte notes et risques du projet sur 4 semaines dans le périmètre (droit du directeur ou de l'administrateur), pseudonymise, appelle `AssistantRedaction` (simulé par défaut), valide chaque élément, journalise via `JournalAppelsIa` sans contenu, applique `PlafondAppelsIa` et la fonction coupable ; rien n'est publié sans validation du directeur.

## Fichiers à créer ou modifier

- `src/Projet/Application/PreparerPoint/PreparerPointCpDpHandler.php`
- `src/Projet/Application/PreparerPoint/PreparerPointCpDp.php`
- `src/Projet/Domain/Ia/AssistantRedaction.php`
- `src/Projet/Domain/Ia/Pseudonymiseur.php`
- `src/Projet/Domain/Ia/PlafondAppelsIa.php`
- `tests/Unit/Projet/Application/`

## Critères de validation

- [ ] CA-1, CA-2, CA-3, CA-5 et CA-6 au niveau application
- [ ] aucun contenu de note journalisé (testé)
- [ ] plafond appliqué (testé)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
