# TASK-315: Fusion de `Statut` et `StatutCalcule` en un seul type

## Métadonnées
- **ID**: TASK-315
- **US**: US-050
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Test rouge d'abord (gravité, libellés, deux fabriques : `Statut::depuis($texte, $champ)` et `Statut::depuisNiveaux(array $niveaux)`). `StatutCalcule` disparaît ; remplacer ses usages (27 fichiers de `src/Projet` et leurs tests) par `Statut`. Les valeurs stockées ne changent pas (`vert`, `orange`, `rouge`) : aucune migration. Lister d'abord tous les appelants (règle 24), puis remplacer en un seul commit.

## Fichiers à créer ou modifier

- `src/Projet/Domain/Statut.php`
- `src/Projet/Domain/StatutCalcule.php`
- `src/Projet/Domain/SanteProjets.php`
- `src/Projet/Application/SanteProjet/SanteDuProjetHandler.php`
- `src/Projet/Application/DecisionsAPrendre/DecisionsAPrendreHandler.php`
- `src/Projet/Application/EvaluerRegles/EvaluationProjet.php`
- `src/Projet/Infrastructure/Doctrine/DbalSanteProjets.php`
- `tests/Unit/Projet/`

## Critères de validation

- [ ] `StatutCalcule` supprimé, 0 référence restante (`grep`)
- [ ] libellés et gravités testés
- [ ] scénarios Behat de santé inchangés et verts

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
