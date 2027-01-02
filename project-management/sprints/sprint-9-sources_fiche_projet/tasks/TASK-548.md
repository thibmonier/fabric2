# TASK-548: Domaine de la préparation : éléments sourcés et consigne

## Métadonnées
- **ID**: TASK-548
- **US**: US-070
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-547
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `PreparationPoint`, `ElementPreparation` (type, texte, source obligatoire : note ou risque existant du projet), `ConsignePreparationPoint` et règle pure de validation (un élément sans source, ou dont la source n'est pas dans le périmètre, est rejeté ; au plus dix éléments). Tests paramétrés, y compris réponse vide et réponse mal formée.

## Fichiers à créer ou modifier

- `src/Projet/Domain/Ia/PreparationPoint.php`
- `src/Projet/Domain/Ia/ElementPreparation.php`
- `src/Projet/Domain/Ia/ConsignePreparationPoint.php`
- `tests/Unit/Projet/Domain/Ia/`

## Critères de validation

- [ ] CA-1, CA-2 et CA-5 au niveau domaine
- [ ] élément sans source rejeté (testé)
- [ ] Infection sur `src/Projet/Domain/Ia` (MSI ≥ 80 %)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
