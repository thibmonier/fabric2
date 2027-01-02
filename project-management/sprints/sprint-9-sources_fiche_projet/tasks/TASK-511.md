# TASK-511: Analyseur du CSV « people » : préambule, semaines, lignes de personne

## Métadonnées
- **ID**: TASK-511
- **US**: US-067
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 5h
- **Temps passé**: 0h
- **Depends on**: TASK-508, TASK-510
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. `FloatPeopleCsv` (Infrastructure/Csv) : retire le BOM, lit l'organisation et la date d'export (« 02 Jan 2027 10:21 AM », anglais, fuseau de La Fabrique), saute le préambule jusqu'à l'en-tête `Name,Role,Department,Task,Project,Client,Time off,Notes,` puis les semaines « 28 Dec 2026 » (lundis, 12 colonnes au plus), hérite du nom de la personne pour les lignes suivantes, distingue affectation (Project et Client), absence (Time off), SCHEDULED, CAPACITY et ligne vide, convertit les heures en jours (8 h = 1 j), lit en flux sans charger le fichier (mémoire bornée), valide taille et nombre de lignes, ne journalise jamais un nom ni une note.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Csv/FloatPeopleCsv.php`
- `src/Integration/Infrastructure/Csv/LignePeople.php`
- `src/Integration/Domain/FichierInvalide.php`
- `tests/Unit/Integration/Infrastructure/Csv/FloatPeopleCsvTest.php`

## Critères de validation

- [ ] CA-1, CA-2, CA-3 et CA-7 au niveau unitaire
- [ ] mémoire bornée sur un fichier de 100 000 lignes (testé)
- [ ] aucune donnée personnelle journalisée

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
