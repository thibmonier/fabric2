# TASK-529: Jeu fictif : quatre profils avec reste à faire, dont deux non couverts, un non ventilé

## Métadonnées
- **ID**: TASK-529
- **US**: US-063
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 1,5h
- **Temps passé**: 0h
- **Depends on**: TASK-525
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Donner au projet « Portail adhérents » le reste à faire de la maquette (Dév. back 62 j, Dév. front 44 j, QA 24 j, UX / UI 16 j ; total 146 j) et les affectations fermes et provisoires de la maquette ; un lot à historique sans profil pour « Non ventilé » ; dates relatives, rechargeable, sans casser le total du projet de l'accueil.

## Fichiers à créer ou modifier

- `src/Integration/Infrastructure/Fixtures/JeuFictifFixtures.php`
- `src/Integration/Infrastructure/Fixtures/HistoriqueResteAFaire.php`
- `fixtures/csv/08-affectations.csv`
- `tests/Integration/Integration/JeuFictifTest.php`

## Critères de validation

- [ ] les quatre profils de la maquette visibles à la démonstration
- [ ] rechargeable sans doublon
- [ ] suite de fixtures verte

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
