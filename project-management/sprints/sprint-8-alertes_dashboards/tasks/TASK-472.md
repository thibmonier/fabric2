# TASK-472: Domaine : regroupement des temps et temps non saisis

## Métadonnées
- **ID**: TASK-472
- **US**: US-062
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `DetailTemps` regroupe des lignes `(personne, profil, lot, semaine, jours)` par personne, profil ou lot, avec totaux par ligne et colonne ; `TempsNonSaisis` = jours d'affectation ferme sans temps sur la semaine (réutiliser le calcul de `DbalTempsSemaineLecture`) ; le total général égale le consommé de la fiche (propriété testée).

## Fichiers à créer ou modifier

- `src/Projet/Domain/DetailTemps.php`
- `src/Projet/Domain/DecoupageTemps.php`
- `src/Projet/Domain/TempsNonSaisis.php`
- `tests/Unit/Projet/Domain/`

## Critères de validation

- [ ] CA-1, CA-2 et CA-3 au niveau domaine
- [ ] total = consommé de la fiche (testé)
- [ ] valeur absente = `null`, jamais zéro

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
