# US-060: Suivre au plus trois risques majeurs

## Métadonnées
- **ID**: US-060
- **EPIC**: EPIC-002
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-045
- **Dépend de**: US-040, US-014, US-013
- **Bloque**: -
- **Maquette de référence**: `fiche-projet*.html`, `point-hebdomadaire*.html` ; carte « Risques majeurs », formulaire et bandeau du point à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** suivre au plus trois risques majeurs sur mon projet, chacun avec une action, un responsable et une échéance,
**afin** de les traiter, et voir en tête du point hebdomadaire suivant toute action échue.

## Écarts admis avec la maquette

- Aucune maquette de risque : carte de la fiche, formulaire et bandeau des actions échues en tête du point hebdomadaire produits en TASK UX, à valider par le PO.
- Réponse par défaut : un risque = libellé, gravité (faible, moyenne, élevée), une action, son responsable et son échéance ; au plus trois risques ouverts par projet, un risque clos n'est plus compté.

## Critères d'Acceptation

### CA-1 (nominal) : Déclarer un risque
```gherkin
GIVEN un chef de projet sur la fiche de son projet
WHEN il déclare un risque avec libellé, gravité, action, responsable et échéance
THEN il apparaît dans la carte « Risques majeurs » avec son action et son échéance
```

### CA-2 (erreur) : Quatrième risque
```gherkin
GIVEN un projet qui porte trois risques ouverts
WHEN le chef de projet tente d'en déclarer un quatrième
THEN la déclaration est refusée avec le message « Trois risques majeurs au plus : clos ou modifie l'un d'eux », par l'écran comme par l'API (422)
```

### CA-3 (erreur) : Champs obligatoires
```gherkin
GIVEN le formulaire d'un risque
WHEN le libellé, la gravité, l'action, le responsable ou l'échéance manque
THEN la déclaration est refusée avec un message par champ
```

### CA-4 (nominal) : Action échue en tête du point
```gherkin
GIVEN un risque dont l'action est échue depuis le 02/01
WHEN le chef de projet ouvre le point hebdomadaire suivant
THEN un bandeau « Actions de risque échues » en tête du formulaire cite le risque, l'action et l'échéance, avant les autres sections
```

### CA-5 (nominal) : Clore un risque
```gherkin
GIVEN un risque ouvert
WHEN le chef de projet le clôt
THEN il sort de la carte, ne compte plus dans les trois, et n'apparaît plus en tête du point
```

### CA-6 (erreur) : Projet hors périmètre
```gherkin
GIVEN un chef de projet qui n'est pas responsable du projet
WHEN il tente de déclarer ou de clore un risque, par l'écran ou par l'API
THEN l'accès est refusé (403) ; le directeur les lit
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Carte et formulaire en Live Component sur la fiche projet, bandeau en tête de `PointHebdo`, clavier et lecteur d'écran, thèmes clair et sombre, 375 px |
| API (API Platform) | `GET` et `POST /api/v1/projets/{id}/risques`, `POST …/risques/{id}/cloture`, le point hebdomadaire à ouvrir expose `risquesEchus`, mêmes handlers et voter que l'écran, RFC 9457 |
| Base de données | Table `risque`, plafond de trois risques ouverts tenu dans une transaction verrouillant le projet, migration réversible |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Se distingue des notes-actions (US-014, `ActionEchue`) : le risque est un objet suivi, au plus trois par projet. Dates et ordre de tri relatifs à l'horloge injectée. Conflit probable sur `PointHebdo` et `JeuFictifFixtures`.

## Réalisation sans écran (sprint 8, lane D)

Livré : table `risque` (migration `Version20270105020000`, réversible), domaine `Risque` (libellé ≤ 200, action ≤ 500, responsable ≤ 100 caractères ; gravité faible, moyenne, élevée ; échéance ; un message par champ via `ChampsInvalides`), cas d'usage `DeclarerRisque`, `ModifierRisque`, `CloreRisque`, `ListerRisques`, droit `PROJET_GERER_RISQUES` (chef de projet du projet ; le directeur lit par `PROJET_VOIR`), API `GET` et `POST /api/v1/projets/{id}/risques`, `POST …/risques/{risqueId}/cloture` (204), champ `risquesEchus` de `GET …/points-hebdo/nouveau`, jeu fictif `RisquesFixtures`. Le bandeau, la carte et le formulaire (TASK UX, FE-WEB, REV) attendent la validation des maquettes par le PO.

Décisions du PO appliquées : un risque = libellé, gravité, une action, un responsable, une échéance ; au plus trois ouverts ; un risque clos ne compte plus.

Décisions de réalisation :
- Plafond tenu dans une transaction qui verrouille la ligne du projet (`SELECT … FOR UPDATE`) avant de compter les risques ouverts : deux déclarations simultanées s'exécutent l'une après l'autre. Message : « Trois risques majeurs au plus : clos ou modifie l'un d'eux » (422 côté API, champ `risques`).
- Action échue = risque ouvert dont l'échéance est antérieure au jour (le jour même n'est pas échu) ; comparaison par jour civil, heure de l'horloge injectée. Les risques échus sont rendus du plus ancien au plus récent, avec leurs jours de retard.
- Un risque d'un autre projet est traité comme inconnu (404) à la modification et à la clôture : pas d'IDOR. Un risque clos ne se modifie plus ; clore un risque déjà clos est sans effet.
- L'auteur est stocké par code de compte (`cree_par`), jamais en clair. Le responsable de l'action est un texte libre (comme pour les notes-actions).
- `ModifierRisque` n'a pas de route d'API : l'écran seul le demande (FE-WEB), l'API du sprint se limite à lister, déclarer et clore.

Non vérifié : l'affichage (aucun gabarit touché), le rendu du bandeau en tête du point.

## Réalisation des écrans (sprint 8, lane F)

Livré : Live Component `DeclarationRisque` (carte « Risques majeurs » de la fiche : ajout, modification, clôture avec confirmation et focus conservé sur « Garder », résumé d'erreurs focalisable, bouton d'ajout désactivé et expliqué à trois risques, état vide explicite) ; bandeau « Actions de risque échues » en tête du point hebdomadaire (tableau, lien « Voir les risques »), absent sans action échue. Mêmes handlers et même droit (`PROJET_GERER_RISQUES`, lecture par `PROJET_VOIR`) que l'API ; le directeur lit sans aucune action de gestion. Tests : `features/projet/risques.feature` (CA-1 à CA-6, parité écran/API, 403 du composant).

Écarts admis avec la maquette :
- Le formulaire s'ouvre dans la carte (Live Component) et non sur un écran séparé `risque-formulaire` ; il n'est donc pas comparé côte à côte.
- « Responsable » est un champ texte libre (le domaine stocke un texte, comme les notes-actions), pas une liste de collaborateurs.
- La règle « l'échéance doit être postérieure à aujourd'hui » de la maquette n'existe pas dans le domaine : une échéance passée est acceptée et donne aussitôt une action échue.
- Le bandeau du point ne liste que les risques (colonne « Origine » absente) : les actions des notes restent « Non alimenté » dans l'aperçu, hors périmètre.
- Les onglets « Sections du projet » de la maquette n'existent pas dans l'application (sous-écrans reliés depuis la fiche, comme au sprint 7) ; le bouton du titre s'appelle « Ajouter un risque » comme la maquette.
