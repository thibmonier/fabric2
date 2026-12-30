# TASK-270: Maquette du bloc « Chiffres de la BU » et du détail d'un chiffre

## Métadonnées
- **ID**: TASK-270
- **US**: US-020
- **Type**: [UX]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Aucune maquette ne montre les tuiles TACE, congés, TJM ni le détail d'un chiffre : `accueil-directeur.html` n'a pas la carte Finance de la fiche, `dashboard-finance.html` (clair seulement) montre la page Finance complète, hors périmètre du sprint. Produire dans le canvas, dans la charte et les tokens de `theme.css`, en clair, en sombre et à 375 px : (1) bloc de 8 tuiles de l'accueil du directeur (TACE, intercontrat, congés, CA produit, marge, TJM réalisé, carnet, facturation du mois) avec cible, libellé « sous la cible de 85 % », état « non disponible » avec fraîcheur ; (2) détail d'un chiffre : tendance sur 6 mois, formule, valeur du mois. PO ; export.

## Fichiers à créer ou modifier

- `artifact R24xf4PKSbAeMUfLWfeaLj : project/*.dc.html`
- `design/maquettes/chiffres-bu.html`
- `design/maquettes/chiffres-bu-sombre.html`
- `design/maquettes/chiffre-bu-detail.html`
- `design/maquettes/chiffre-bu-detail-sombre.html`
- `project-management/backlog/user-stories/US-020-chiffres-bu.md`

## Critères de validation

- [ ] validation explicite du PO
- [ ] copies HTML versionnées (clair, sombre, mobile)
- [ ] écarts admis listés (page Finance complète, filtres, export CSV)

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
