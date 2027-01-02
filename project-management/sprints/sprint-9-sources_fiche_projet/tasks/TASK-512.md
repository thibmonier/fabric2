# TASK-512: FloatPeopleSourceAdapter : lot au format commun, correspondances, contrôle des totaux

## Métadonnées
- **ID**: TASK-512
- **US**: US-067
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: TASK-511
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `FloatPeopleSourceAdapter` implémente `SourceAdapter` (`verifier` : taille, en-têtes ; `lire` : `LotImport` d'affectations et d'absences) ; les identifiants de personne, de projet et de client passent par les correspondances (US-004) et créent des anomalies quand ils sont inconnus ; SCHEDULED est comparé à la somme des lignes lues (anomalie « total planifié incohérent ») ; le lot est identique à celui de l'API pour les mêmes données (CA-2 de l'US-002).

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Float/FloatPeopleSourceAdapter.php`
- `src/Integration/Domain/TypeAnomalie.php`
- `src/Integration/Domain/ReferentielInterne.php`
- `tests/Unit/Integration/Infrastructure/Float/`

## Critères de validation

- [ ] CA-2, CA-3, CA-4 et CA-5 au niveau application
- [ ] lot équivalent à celui de `AllocationsFloatJson` sur les mêmes données (testé)
- [ ] aucune création d'objet sur identifiant inconnu

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
