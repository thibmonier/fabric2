# US-065: Répondre 404 pour un projet hors périmètre sur tous les écrans et API du projet

## Métadonnées
- **ID**: US-065
- **EPIC**: EPIC-002
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-019
- **Dépend de**: US-001, US-003
- **Bloque**: -
- **Maquette de référence**: Aucune : comportement d'erreur, la page 404 de la coque existe déjà.
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** que les écrans et l'API d'un projet qui n'est pas le mien répondent comme s'il n'existait pas (404),
**afin** de ne rien apprendre de l'existence des projets des autres.

## Écarts admis avec la maquette

- Le PO a décidé (02/01/2027) d'aligner la fiche projet, le reste à faire, les notes, l'échéancier, le staffing et l'arbitrage sur les écrans neufs (alertes, risques, temps : `exigerVoirOuIgnorer`).
- Le directeur et l'administrateur gardent leur droit de lecture (200). L'écriture par un chef de projet hors périmètre répond aussi 404, jamais 403 : la décision de l'audit de sécurité du sprint 8.
- Décision du PO du 02/01/2027 : l'administrateur ouvre les fiches projet **en lecture** (200 sur tout écran et toute API de lecture, liste des projets comprise) ; il n'écrit jamais (403, le projet lui est visible). Il garde ses règles de masquage (marge et coûts masqués, US-008), son accueil d'administration et la fermeture de la liste des alertes (403, décision au plus sûr : outil de pilotage).

## Critères d'Acceptation

### CA-1 (erreur) : Fiche et sous-écrans
```gherkin
GIVEN un chef de projet qui n'est pas responsable du projet P
WHEN il ouvre la fiche, le staffing, le reste à faire, les notes, l'échéancier ou l'arbitrage de P
THEN la réponse est 404 pour chacun, sans titre ni nom de projet
```

### CA-2 (erreur) : API
```gherkin
GIVEN le même chef de projet
WHEN il appelle `GET` ou `POST` sur `/api/v1/projets/{id}` et ses ressources (staffing, notes, échéancier, arbitrage, reste à faire)
THEN la réponse est 404 RFC 9457, identique à celle d'un identifiant inexistant
```

### CA-3 (erreur) : Écriture hors périmètre
```gherkin
GIVEN le même chef de projet
WHEN il tente de saisir un reste à faire, d'ajouter une note ou de demander un arbitrage sur P
THEN la réponse est 404 et aucune donnée n'est écrite
```

### CA-4 (nominal) : Directeur et administrateur
```gherkin
GIVEN un directeur
WHEN il ouvre la fiche de P
THEN la réponse est 200 ; les écrans d'écriture du chef de projet répondent 404 pour lui s'il n'est pas responsable
```

```gherkin
GIVEN un administrateur
WHEN il ouvre la fiche, le staffing, le reste à faire, les notes, l'échéancier ou l'arbitrage de P
THEN la réponse est 200, sans aucun bouton d'écriture, marge et coûts masqués
AND toute écriture (reste à faire, note, arbitrage, besoin, risque, point, préparation du point) répond 403 sans rien écrire
```

### CA-5 (nominal) : Aucune fuite
```gherkin
GIVEN le chef de projet hors périmètre
WHEN il lance une recherche ou ouvre la liste des projets
THEN P n'apparaît nulle part, et le temps de réponse d'un 404 et d'un identifiant inexistant est le même ordre de grandeur
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Sécurité | `exigerVoirOuIgnorer` partout où `exigerVoir` sert encore dans `Projet/Presentation` (écran et API) |
| Tests | Test paramétré sur toutes les routes de projet : hors périmètre = 404, dans le périmètre = 200 ; test d'architecture qui interdit `exigerVoir(` nu dans `Presentation` |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Limite connue du sprint 8 : « les autres écrans projet répondent encore 403 hors périmètre ». Se fait avant les onglets (même contrôleur), une seule lane.

## Réalisation

- `DroitProjets::exigerVoir` est désormais privée : tout écran, Live Component et API de projet passe par `exigerVoirOuIgnorer` (404), y compris les gardes d'écriture (`exigerSaisirResteAFaire`, `exigerNoter`, `exigerDemanderArbitrage`, `exigerRepondreArbitrage`, `exigerDeclarerBesoin`, `exigerSaisirPointHebdo`) qui vérifient d'abord la visibilité. Le 403 reste pour qui voit le projet sans pouvoir agir (le directeur en écriture).
- Tests : `RoutesProjetHorsPerimetreTest` (toute route portant un projet, énumérée depuis le routeur ; une route sans cas fait échouer la suite), `PresentationProjetSans403NuTest` (garde d'architecture), `features/acces/projets-hors-perimetre.feature` (CA-1 à CA-5). Tests et scénarios qui attendaient 403 passés à 404.
- Décision du PO du 02/01/2027 : `Utilisateur::perimetreProjets()` donne `tous()` à l'administrateur ; `ProjetVoter` lui accorde PROJET_VOIR et PROJETS_LISTER, lui refuse PROJET_NOTER et PROJET_PREPARER_POINT (directeur seul, appels IA facturés). Nouveau droit `PROJETS_PILOTER` (chef de projet, directeur) pour l'accueil des projets (l'API `/accueil` reste 403 pour l'administrateur), la liste des alertes (écran et API) et les entrées « de projet » du menu ; l'administrateur n'a que « Projets » en plus. La préparation du point lui répond 403 (il voit le projet), au chef de projet 404 (inchangé).
- Usages du périmètre vérifiés : liste des projets (lecture, voulu), alertes prioritaires de l'accueil, liste des alertes et projet « à ouvrir » du menu : tous derrière PROJETS_PILOTER, donc inchangés pour l'administrateur. Les écritures ont un rôle requis dans le voter.
- Tests : `AdministrateurLitLesProjetsTest` (liste, fiche sans bouton, masquage, accueil et alertes fermés, menu), `RoutesProjetHorsPerimetreTest` (chaque route : 200 en lecture, 403 en écriture), `ProjetVoterTest`, scénario Behat CA-4 étendu. Écart de limite : le détail d'une alerte (PROJET_VOIR) est lisible par l'administrateur, sans aucune action de traitement.
