# TASK-260: Indicateur « Facturé » alimenté par l'échéancier (écran et API)

## Métadonnées
- **ID**: TASK-260
- **US**: US-040
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3h
- **Temps passé**: 0h
- **Depends on**: TASK-259
- **Créé le**: 2026-12-30
- **Mis à jour**: 2026-12-30

## Description

Test rouge d'abord. `Echeancier` (Projet) calcule le montant facturé (échéances au statut facturé) et sa part du montant du contrat ; `FicheIndicateurs` et `IndicateursApi` l'exposent à la place de « Indisponible » et de « La facturation n'est pas encore suivie ». Masqué comme l'échéancier quand la marge est masquée (`EcheancierProjet::masquer`, US-008) : ni euro ni part du contrat. Aucun échéancier : « Aucune échéance » et non zéro.

## Fichiers à créer ou modifier

- `src/Projet/Application/Echeancier/Echeancier.php`
- `src/Projet/Presentation/EcheancierProjet.php`
- `src/Projet/Presentation/Web/FicheIndicateurs.php`
- `src/Projet/Presentation/Api/IndicateursApi.php`
- `src/Projet/Presentation/Api/IndicateursProvider.php`
- `templates/components/FicheIndicateurs.html.twig`
- `docs/openapi.json`

## Critères de validation

- [ ] CA-3 et CA-4 couverts (montant, part, masquage)
- [ ] aucune requête SQL de plus
- [ ] OpenAPI exporté

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-6-bu_et_p1. Commandes via Docker (`docker compose exec php …`).
