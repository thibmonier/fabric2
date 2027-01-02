# TASK-534: Règle « source disponible » et dernière valeur connue

## Métadonnées
- **ID**: TASK-534
- **US**: US-068
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 4h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `SourceDisponible` (domaine pur, horloge injectée) : indisponible quand le dernier import a échoué ou qu'aucun import n'est arrivé depuis le seuil (48 h ouvrées, lu dans `seuil`) ; `FraicheurSource` gagne `disponible`, `derniereValeurConnue` et `raison` ; preuve qu'un import en échec ne supprime rien (la transaction est rejouée sur une base de test). Tests paramétrés aux bornes (47 h 59, 48 h, 48 h 01, week-end).

## Fichiers à créer ou modifier

- `src/Shared/Domain/SourceDisponible.php`
- `src/Shared/Application/FraicheurSource.php`
- `src/Shared/Application/FraicheurSources.php`
- `src/Integration/Infrastructure/Doctrine/DbalFraicheurSources.php`
- `tests/Unit/Shared/Domain/`

## Critères de validation

- [ ] CA-1, CA-3, CA-4 et CA-6 au niveau domaine
- [ ] bornes testées
- [ ] aucune donnée supprimée par un import en échec (testé)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
