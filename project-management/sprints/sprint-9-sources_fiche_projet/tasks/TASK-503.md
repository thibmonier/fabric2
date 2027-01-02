# TASK-503: Règle unique de marge perdue d'un projet, partagée par l'accueil et Finance

## Métadonnées
- **ID**: TASK-503
- **US**: US-059
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord, tests paramétrés aux bornes (marge à terminaison égale, juste sous, au-dessus, valeur absente = `null`). `MargePerduProjet` (domaine Statistiques) : marge perdue d'un projet = marge vendue − marge à terminaison, en euros, seulement si la seconde est inférieure ; une seule règle, une seule classe. `MargePerdueHandler` de l'accueil (`Projet/Application/MargePerdue`) la cumule sur les projets critiques ; `FinanceLecture` la calcule sur tous les projets ; l'ancien calcul parallèle est supprimé (règle 24). Règle et périmètres consignés dans l'ADR-012. Coûts masqués : aucune valeur.

## Fichiers à créer ou modifier

- `src/Statistiques/Domain/MargePerduProjet.php`
- `src/Projet/Application/MargePerdue/MargePerdueHandler.php`
- `src/Statistiques/Application/ConsulterFinance/ConsulterFinanceHandler.php`
- `src/Statistiques/Domain/FinanceLecture.php`
- `docs/adr/ADR-012-ecrans-staffing-finance.md`
- `tests/Unit/Statistiques/Domain/`

## Critères de validation

- [ ] CA-1, CA-2 et CA-4 au niveau application
- [ ] une seule classe porte la règle (grep)
- [ ] Infection sur `src/Statistiques/Domain` (MSI ≥ 80 %)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
