# TASK-487: 404 hors périmètre sur les écrans et l'API de la fiche, du reste à faire, des notes, de l'échéancier, du staffing et de l'arbitrage

## Métadonnées
- **ID**: TASK-487
- **US**: US-065
- **Type**: [BE]
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Estimation**: 3,5h
- **Temps passé**: 0h
- **Depends on**: -
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Description

Test rouge d'abord. Remplacer `exigerVoir` par `exigerVoirOuIgnorer` partout où un écran ou une API de projet l'utilise encore (`SousEcransProjetController` ligne 111 et alentour, `ProjetsController`, `SaisieResteAFaire`, `FilNotes`, `DemandeArbitrage`, `ReponseArbitrage`, `PointHebdo`, providers et processeurs d'API du staffing, du reste à faire, des notes, de l'échéancier et de l'arbitrage) ; l'écriture hors périmètre répond aussi 404. Vérifier que ni la liste, ni la recherche, ni les liens de l'accueil ne laissent voir un projet hors périmètre. Commentaire `shortcut:` pour toute exception.

## Fichiers à créer ou modifier

- `src/Projet/Presentation/Web/SousEcransProjetController.php`
- `src/Projet/Presentation/Web/ProjetsController.php`
- `src/Projet/Presentation/Web/SaisieResteAFaire.php`
- `src/Projet/Presentation/Web/FilNotes.php`
- `src/Projet/Presentation/Web/DemandeArbitrage.php`
- `src/Projet/Presentation/Web/ReponseArbitrage.php`
- `src/Projet/Presentation/Web/PointHebdo.php`
- `src/Projet/Presentation/Api/`
- `src/Projet/Presentation/DroitProjets.php`

## Critères de validation

- [ ] CA-1, CA-2 et CA-3 au niveau application
- [ ] aucune route projet ne répond 403 à un chef de projet hors périmètre (grep)
- [ ] réponse d'un 404 identique à celle d'un identifiant inexistant

## Bloqueur

_Aucun bloqueur actuellement_

## Definition of Done

- [ ] Code écrit et fonctionnel (TDD : test rouge d'abord)
- [ ] Tests associés passent
- [ ] Code reviewé

---

## Notes

Sprint : sprint-9-sources_fiche_projet. Commandes via Docker (`docker compose exec php …`).
