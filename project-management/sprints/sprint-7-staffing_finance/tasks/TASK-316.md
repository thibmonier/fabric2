# TASK-316: Port de lecture des personnes connues, sans SQL sur `collaborateur`

## Métadonnées
- **ID**: TASK-316
- **US**: US-050
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord. `DbalPersonnesConnues` (Projet) lit `collaborateur` du module Integration : le remplacer par un port dans `Shared/Application` (réutiliser ou étendre `NomsAffichage` s'il suffit, règle 24) dont l'adaptateur DBAL vit dans Integration ou Staffing, là où la table est mappée. Supprimer le commentaire `shortcut:` du fichier et l'éventuelle exception Deptrac ajoutée au sprint 6. La pseudonymisation de la synthèse IA doit produire exactement le même texte.

## Fichiers à créer ou modifier

- `src/Projet/Infrastructure/Ia/DbalPersonnesConnues.php`
- `src/Shared/Application/NomsAffichage.php`
- `src/Integration/Infrastructure/Doctrine/`
- `config/services.yaml`
- `deptrac.yaml`
- `tests/Unit/Projet/Domain/Ia/`

## Critères de validation

- [ ] aucun SQL sur `collaborateur` dans `src/Projet`
- [ ] Deptrac sans exception ajoutée
- [ ] texte pseudonymisé identique (test de caractérisation écrit d'abord)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
