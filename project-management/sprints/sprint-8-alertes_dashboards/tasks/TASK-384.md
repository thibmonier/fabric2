# TASK-384: État de sonde « refusé : facturation »

## Métadonnées
- **ID**: TASK-384
- **US**: US-052
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 2h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Description

Test rouge d'abord. `EtatSonde` gagne `RefuseFacturation` ; `SondeAnthropic` classe un `APIStatusException` 400 dont le type d'erreur structuré du SDK est une erreur de facturation, sans lire ni reprendre le message brut ; tout autre 400 reste `Injoignable`. `VerifierConnecteursCommand` affiche « refusé : facturation » (code de sortie propre) ; le README dit quoi faire. Jamais la clé ni le corps en sortie ni dans les journaux.

## Fichiers à créer ou modifier

- `src/Shared/Domain/EtatSonde.php`
- `src/Shared/Domain/ResultatSonde.php`
- `src/Projet/Infrastructure/Ia/SondeAnthropic.php`
- `src/Integration/Presentation/Cli/VerifierConnecteursCommand.php`
- `tests/Unit/Projet/Infrastructure/Ia/`
- `README.md`

## Critères de validation

- [ ] CA-1 et CA-2 couverts (MockHttpClient)
- [ ] aucun secret en sortie (testé)
- [ ] README à jour

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-8-alertes_dashboards. Commandes via Docker (`docker compose exec php …`).
