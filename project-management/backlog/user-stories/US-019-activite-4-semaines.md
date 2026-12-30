# US-019: Activité des 4 semaines suivantes et alertes de staffing

## Métadonnées
- **ID**: US-019
- **EPIC**: EPIC-004
- **Sprint**: sprint-5-alertes_accueils
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-017
- **Dépend de**: US-010, US-022
- **Bloque**: US-020
- **Spec Technique**: tech-spec § 5.2 (ActiviteQuatreSemaines) ; ADR-003 ; erd.md (fait_quotidien_personne)

## User Story

**En tant que** directeur de La Fabrique (P-002),
**je veux** voir l'activité des 4 semaines suivantes,
**afin** d'anticiper l'intercontrat.

## Conversation

- Seuils d'intercontrat hebdomadaire (10 % / 15 %) à confirmer ?
- Faut-il la liste nominative des personnes sans mission ?

### Réponses retenues (PO, 2026-12-29)

- Seuils orange 10 % et rouge 15 % (CDC § 10, non validés par la finance) : stockés en base (table `seuil_intercontrat`), modifiables sans redéploiement ; une semaine est orange à partir de 10 %, rouge à partir de 15 %.
- Pas de liste nominative : l'écran et l'API ne donnent que des effectifs par semaine.
- Les alertes de staffing sont calculées à l'affichage et jamais enregistrées (la table `alerte` est liée à un projet).
- Pas de table `fait_quotidien_personne` : la requête DBAL lit `affectation`, `absence` et `collaborateur` (`shortcut:` dans `DbalActiviteLecture`, à reprendre si la requête dépasse 200 ms).

### Règles de calcul

- Population : les personnes facturables (`collaborateur.facturable`) ; les non facturables n'entrent dans aucun effectif ni dans le taux (CA-5).
- Fenêtre : les 4 semaines qui suivent la semaine courante (lundi suivant, fuseau Europe/Paris, horloge injectée) ; `semaines` de 1 à 12 dans l'API.
- Chaque personne facturable tombe dans une seule catégorie par semaine : en congés (absence ≥ capacité hebdomadaire), sinon ferme (au moins un jour ferme), sinon provisoire, sinon sans mission.
- Sans aucune affectation sur la fenêtre, le staffing est réputé non importé : les effectifs restent dits, mais aucun taux ni alerte (jamais un 100 % inventé) et la carte affiche « Aucune donnée de staffing ».
- Taux d'intercontrat = sans mission ÷ (facturables − en congés), au centième ; aucun taux quand personne n'est disponible.

## Critères d'Acceptation

### CA-1 (nominal) : Activité par semaine
```gherkin
GIVEN les affectations du jeu fictif
WHEN l'accueil DP s'affiche
THEN par semaine : ferme, provisoire, congés, sans mission et taux d'intercontrat
```

### CA-2 (alternatif) : Alerte d'intercontrat
```gherkin
GIVEN un taux d'intercontrat de 12 % une semaine
WHEN l'accueil s'affiche
THEN la semaine est signalée orange avec un libellé
```

### CA-3 (alternatif) : Tableau de données
```gherkin
GIVEN le graphique d'activité
WHEN je consulte la version tableau
THEN les mêmes valeurs sont lisibles au clavier et au lecteur d'écran
```

### CA-4 (erreur) : Motif d'absence
```gherkin
GIVEN des absences importées
WHEN l'accueil s'affiche
THEN aucun motif d'absence n'est affiché ni présent dans l'API
```

### CA-5 (erreur) : Personne non facturable
```gherkin
GIVEN une personne non facturable sans mission
WHEN le taux est calculé
THEN elle n'entre pas dans le taux d'intercontrat
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Accueil DP > ActiviteQuatreSemaines (graphique + tableau) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/bu/activite?semaines=4 ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | fait_quotidien_personne, affectation, absence ; migration versionnée et réversible |

## Notes techniques

Formule TauxIntercontrat (CDC §10).

## Écarts admis avec la maquette

Maquette : section « Staffing et ressources » de `design/maquettes/accueil-directeur-alimente.html` et `-sombre` (le graphique reste sur sa surface claire en thème sombre, comme les autres graphiques, DES-03).

- Cartes « Taux d'activité (TACE) » et « Besoins non couverts » : hors périmètre (aucune story), non livrées. Restent « Intercontrat » (moyenne de la fenêtre) et « En congés » (minimum à maximum par semaine).
- Moyenne d'intercontrat = total des sans mission ÷ total des disponibles sur la fenêtre (moyenne pondérée), pas la moyenne des taux.
- KPI de tête « Intercontrat en S7 » : la semaine au taux le plus élevé de la fenêtre, avec son niveau en toutes lettres.
- Le sous-titre indique « Activité des N personnes… » avec N = personnes facturables ; le lien « Analyser le staffing » n'existe pas encore (pas d'écran), il n'est pas affiché.
- Le graphique est un ECharts en barres empilées horizontales (la maquette dessine un SVG à la main) ; le taux de chaque semaine et son niveau (« à surveiller », « critique ») sont dits dans l'étiquette et dans le tableau de données, jamais par la seule couleur.
- Le tableau de données est replié derrière le graphique quand JavaScript est actif, ouvert sinon.
- Libellés de semaine « S4 · 25/01 » (la maquette écrit « 25 janv. ») ; taux affiché à une décimale dans le KPI et la tuile (maquette), au centième dans le tableau.
- Les effectifs sont des personnes (la maquette parle d'« affectations fermes » pour des effectifs de personnes) ; aucun motif d'absence nulle part (CA-4).

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 4` | - |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

0/0 tasks complétées (0%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [x] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [x] Tests unitaires passent
- [x] Tests d'intégration passent (dont droits écran et API)
- [x] Documentation mise à jour (OpenAPI exporté)
