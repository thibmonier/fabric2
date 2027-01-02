# US-061: Confronter le staffing prévu et le reste à faire

## Métadonnées
- **ID**: US-061
- **EPIC**: EPIC-002
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-042
- **Dépend de**: US-010, US-006, US-047
- **Bloque**: -
- **Maquette de référence**: `staffing-projet*.html`, `fiche-projet*.html` ; carte « Staffing prévu et reste à faire » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** confronter le staffing prévu au reste à faire de mon projet,
**afin** de connaître l'écart en jours et la date de fin qui en résulte.

## Écarts admis avec la maquette

> Levés par l'US-063 : la carte à quatre tuiles est remplacée par la confrontation par profil de la maquette (voir « Comparaison à la maquette » de la fiche US-063).

- La maquette du staffing du projet ne confronte pas le reste à faire : carte produite en TASK UX, à valider par le PO.
- Réponse par défaut : écart = reste à faire − jours affectés (fermes et provisoires) à partir de la semaine courante ; date de fin = fin de la semaine où le cumul atteint le reste à faire, sinon « Non couvert : il manque X j » sans extrapolation.

## Critères d'Acceptation

### CA-1 (nominal) : Écart en jours
```gherkin
GIVEN un reste à faire de 146 j et 120 j affectés jusqu'à fin mars
WHEN le chef de projet ouvre le staffing du projet
THEN la carte affiche « Écart : 26 j non couverts »
```

### CA-2 (nominal) : Date de fin résultante
```gherkin
GIVEN un staffing dont le cumul atteint le reste à faire la semaine du 16/03
WHEN la carte s'affiche
THEN elle indique « Fin prévue : semaine du 16/03 » et l'écart avec la fin contractuelle en semaines
```

### CA-3 (alternatif) : Staffing insuffisant
```gherkin
GIVEN un staffing qui n'atteint jamais le reste à faire sur l'horizon importé
WHEN la carte s'affiche
THEN elle dit « Non couvert : il manque 26 j », sans date inventée
```

### CA-4 (alternatif) : Reste à faire absent
```gherkin
GIVEN un projet sans reste à faire saisi
WHEN la carte s'affiche
THEN elle dit « Reste à faire non saisi » avec un lien vers la saisie, jamais zéro
```

### CA-5 (nominal) : Provisoire distingué du ferme
```gherkin
GIVEN des affectations fermes et provisoires
WHEN la carte s'affiche
THEN l'écart est donné avec le ferme seul et avec le provisoire en plus, chacun nommé
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Carte sur le staffing du projet et rappel sur la fiche, texte pour lecteur d'écran |
| API (API Platform) | `GET /api/v1/projets/{id}/staffing` expose `ecartResteAFaire`, `dateFinResultante`, mêmes handler et voter que l'écran |
| Statistiques / Projet | Formule pure testée à 100 %, ajoutée à l'ADR-012 |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Réutilise `ConsulterStaffingHandler` (8 semaines) et `ResteAFaire`. Les affectations au-delà de 8 semaines sont lues jusqu'à 26 semaines pour la date de fin.

## Réalisation sans écran (sprint 8, lane D)

Livré : `EcartStaffing` et `FinResultante` (formules pures en centièmes de jour), `ConfronterStaffingHandler` (horizon de 26 semaines à partir du lundi courant, en une requête sur `affectation`, plus la fin prévue du projet), champs `ecartResteAFaire` et `dateFinResultante` de `GET /api/v1/projets/{id}/staffing`. La carte (TASK UX, FE-WEB, REV) attend la validation des maquettes par le PO.

Formules (à reprendre dans l'ADR-012 par la lane C, TASK-430), avec R le reste à faire courant du projet (fiche projet), F(s) et P(s) les jours fermes et provisoires affectés au projet la semaine s, de la semaine courante à la semaine courante + 25 :
- écart ferme = R − Σ F(s) ; écart avec le provisoire = R − Σ (F(s) + P(s)). Positif : jours non couverts ; négatif : staffing supérieur au reste à faire. Les deux sont toujours donnés (CA-5).
- date de fin résultante = la première semaine s* (désignée par son lundi) telle que Σ(s ≤ s*) (F + P) ≥ R. Sinon « non couvert » avec le manquant R − Σ (F + P) sur l'horizon, sans extrapolation au-delà.
- R = 0 : déjà atteint, la fin est la première semaine de l'horizon. R non saisi : ni écart ni date (« Reste à faire non saisi », jamais zéro).
- écart avec la fin contractuelle (`projet.fin_prevue`) = nombre de semaines entre le lundi de la fin contractuelle et la fin résultante (positif : après le contrat) ; absent sans fin prévue ou sans couverture.
- Bornes testées : cumul exact, juste insuffisant (0,01 j), reste à faire nul, aucune affectation, semaines vides, ordre des semaines indifférent.

Écart avec le jeu fictif (TASK-468) : le jeu donne un projet couvert et un projet insuffisamment couvert ; le troisième état (reste à faire non saisi) n'y figure pas, car `JeuDemoRealisteTest` exige un reste à faire sur les douze projets et en retirer un changerait l'atterrissage et les montants d'accueil. À décider avec le PO (un treizième projet sans reste à faire, ou adapter `JeuDemoRealisteTest`).

Non vérifié : l'affichage, le texte pour lecteur d'écran.

## Réalisation des écrans (sprint 8, lane F)

Livré : carte « Staffing prévu et reste à faire » au-dessus du graphique de l'écran Staffing du projet (reste à faire, staffing prévu ferme et provisoire, écart, fin résultante avec l'écart en semaines à la fin contractuelle), rappel d'une ligne dans la carte de staffing de la fiche. Mêmes handlers (`ConfronterStaffingHandler`) et même droit que l'API. Tests : `features/projet/staffing-reste-a-faire.feature` (CA-1 à CA-5, parité, 403). L'état « reste à faire non saisi » est couvert par les tests, sans 13e projet (décision du PO).

Écarts admis avec la maquette :
- La confrontation est au niveau du projet, pas par profil : le reste à faire est saisi par lot, jamais par profil ; le tableau « Confrontation par profil » et le graphique par profil ne sont pas livrés.
- L'écart est dit en texte selon la règle de la fiche (positif : « N j non couverts », négatif : « N j de marge »), pas signé « prévu moins reste à faire » comme sur la maquette ; le ferme seul et le provisoire en plus sont nommés tous deux.
- La fin résultante est une semaine (« Fin prévue : semaine du 25/01 »), pas un numéro de semaine du projet ; sans couverture, « Non couvert : il manque N j ».
- L'encadré « Comment lire la date de fin » n'est pas repris : la carte le dit dans sa note.
