# TASK-346: ADR-012 : formules du staffing, de la finance et périmètre des écrans

## Métadonnées
- **ID**: TASK-346
- **US**: US-046
- **Type**: [DOC]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Description

Tableau des chiffres des deux écrans : capacité de la semaine (`capacite_hebdo_jours` moins absences), charge ferme et provisoire (`affectation.nature`), taux d'occupation d'une personne, « libre » (aucune affectation), « sous-chargée » (< 80 %, seuil en base), « au-dessus de 100 % », intercontrat et TACE (formules de l'ADR-009), besoin non couvert (besoin déclaré moins affecté, US-047), « jours libres » par profil ; CA produit sur 12 mois, produit à facturer, avance de facturation, marge perdue totale. Périmètre : pas de site, pas de pipeline, pas de simulation, pas d'export. Seuils isolés dans `seuil` (ADR-003). Valider avec le PO.

## Fichiers à créer ou modifier

- `docs/adr/ADR-012-ecrans-staffing-finance.md`
- `project-management/backlog/user-stories/US-046-ecran-staffing-ressources.md`
- `project-management/backlog/user-stories/US-048-ecran-finance.md`
- `project-management/tech-spec.md`

## Critères de validation

- [ ] tableau formule / source / seuil validé par le PO
- [ ] ADR-012 au statut accepté
- [ ] écarts de périmètre consignés

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-7-staffing_finance. Commandes via Docker (`docker compose exec php …`).
