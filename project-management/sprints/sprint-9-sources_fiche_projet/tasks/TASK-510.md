# TASK-510: Fixtures fictives : export « people » de test (noms inventés)

## Métadonnées
- **ID**: TASK-510
- **US**: US-067
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-508
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Créer `fixtures/float-people/export-fictif.csv` (BOM, préambule, 12 semaines, trois personnes inventées, affectations, « Absence » et « SIRH », SCHEDULED et CAPACITY, une ligne incohérente, un projet inconnu) et ses variantes de test (fichier vide, en-tête absent, virgule et guillemets dans Notes). Aucun nom réel, aucun fichier d'export réel n'est lu ni versionné ; les correspondances des fixtures (`CorrespondancesFloatFixtures`) sont étendues.

## Fichiers à créer ou modifier

- `fixtures/float-people/export-fictif.csv`
- `fixtures/float-people/export-sans-entete.csv`
- `src/Integration/Infrastructure/Fixtures/CorrespondancesFloatFixtures.php`
- `tests/Support/`

## Critères de validation

- [ ] aucun nom réel dans le dépôt
- [ ] chaque cas de l'US-067 a un fichier ou un jeu dédié

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
