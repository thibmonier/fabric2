# US-067: Importer l'export CSV « people » de Float

## Métadonnées
- **ID**: US-067
- **EPIC**: EPIC-006
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-022, FR-032, FR-020, FR-021, FR-031
- **Dépend de**: US-002, US-004, US-024
- **Bloque**: US-068, US-069, US-071
- **Maquette de référence**: `imports*.html`, `imports-float*.html` ; carte « Float (export CSV) » à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** administrateur de la plateforme,
**je veux** déposer l'export CSV « people » de Float et l'importer comme les autres sources, sans jeton d'API,
**afin** de alimenter les affectations et les absences avec de vraies données de Float malgré l'absence de jeton.

## Écarts admis avec la maquette

- Remplace l'appel de l'API Float pour l'import réel : le PO ne peut pas obtenir de jeton, mais peut fournir régulièrement un export CSV. Le port `SourceAdapter`, le format commun (ADR-004) et les correspondances (US-004) sont réutilisés ; l'API Float et son essai réel (US-043, TASK-344) deviennent caducs.
- Format constaté : 4 lignes de préambule (organisation, date et heure de l'export « 02 Jan 2027 10:21 AM », ligne vide, « No filters »), une ligne vide, puis l'en-tête `Name,Role,Department,Task,Project,Client,Time off,Notes,` suivi de 12 colonnes de semaines (« 28 Dec 2026 »…). Par personne : une ligne par affectation (Project et Client renseignés, heures par semaine, 40 = 5 jours) ou par absence (Time off renseigné, Notes libres), puis une ligne `SCHEDULED`, une ligne `CAPACITY`, une ligne vide. Virgule, BOM UTF-8 possible. Fixtures de test entièrement fictives.
- Réponses par défaut à faire valider : 8 h = 1 jour (40 h = 5 j) ; la semaine commence le lundi de la colonne ; tout ce qui vient de Float est « ferme » (le CSV ne distingue pas le provisoire) ; la colonne Task est ignorée ; les lignes SCHEDULED et CAPACITY ne sont pas importées mais contrôlent les heures lues (écart = anomalie) ; « Absence » et « SIRH » sont deux types d'absence sans motif affiché (FR-017) ; la date d'export du préambule est la fraîcheur de la source, pas la date de dépôt ; un export rejoué à l'identique ne crée pas de doublon (FR-021).
- US-043 est close côté Float comme « remplacée par l'import CSV » (réponse par défaut à faire valider) ; l'essai réel Anthropic reste consigné. `FLOAT_ACTIF` reste désactivé.

## Réalisation sans écran (02/01/2027)

Fait (TASK-508, 510 à 513, 516) : ADR-015 ; analyseur en flux `FloatPeopleCsv` ; `FloatPeopleSourceAdapter` (affectations, absences, contrôle SCHEDULED) ; source `float-people` et date des données (migration `Version20270110030000`) ; dépôt, rejeu sans doublon et fraîcheur ; `POST /api/v1/imports` avec `source=float-people` (contrat OpenAPI inchangé : `source` et `type` sont des chaînes libres) ; US-043 close côté Float.

Règles retenues (réponses par défaut du PO) : 8 h = 1 j ; tout est ferme ; colonne Task ignorée (heures d'un même projet additionnées) ; SCHEDULED comparé à la somme affectations + absences de la semaine (anomalie `total_incoherent`, signalée dans le lot des affectations) ; CAPACITY reconnue et ignorée ; tout « Time off » (Absence, SIRH) = absence sans motif ; clés de correspondance = nom de la personne et « Client / Projet » ; date d'export du préambule = fraîcheur (tuile « Float » = la plus récente entre l'API et l'export) ; l'import quotidien de l'API n'est plus lancé hors dev, test et demo sans jeton.

**Écran livré (TASK-514, 515, 517)** : carte « Float (export CSV) » sur l'écran Imports. Un dépôt lance les deux imports (affectations puis absences) par `DeposerExportFloatPeopleHandler`, qui lit d'abord tout le fichier (`LecteurExportFloatPeople`) : une ligne fautive refuse tout avant le premier dépôt. Un import en cours est désormais limité à un par source et par type (migration `Version20270110080000`), sans quoi le second dépôt aurait répondu 409. Résumé retenu en session (organisation, date d'export, semaines, personnes, affectations, absences, anomalies, écarts de charge, « à rattacher » vers Correspondances). Lignes orphelines : un pied de page (après le dernier bloc, sans heures) est ignoré sans anomalie ; sans heures mais suivi d'une autre personne, ou avec des heures, il est signalé (anomalie de format).

Non vérifié : aucun export réel de Float n'a été lu (interdit) ; le libellé de la ligne de date du préambule et la position des étiquettes SCHEDULED / CAPACITY sont déduits de la description (analyse tolérante : date cherchée par motif, étiquette cherchée dans les 8 premières colonnes).

## Critères d'Acceptation

### CA-1 (nominal) : Lecture du préambule et de l'en-tête
```gherkin
GIVEN un export avec BOM UTF-8, quatre lignes de préambule et douze semaines
WHEN l'administrateur le dépose sur l'écran Imports
THEN l'organisation et la date d'export sont lues, les douze semaines sont reconnues (lundi 28/12/2026 à lundi 15/03/2027), et le résumé les nomme
```

### CA-2 (nominal) : Affectations en jours
```gherkin
GIVEN une personne avec une ligne de projet à 40 h en semaine du 04/01 et 20 h la semaine suivante
WHEN l'import est validé
THEN deux affectations fermes de 5 j et 2,5 j sont écrites sur le bon projet et le bon collaborateur par les correspondances
```

### CA-3 (nominal) : Absences
```gherkin
GIVEN une ligne dont « Time off » vaut « Absence » puis une autre « SIRH », avec des notes libres
WHEN l'import est validé
THEN les jours sont écrits comme absences, les notes ne sont ni importées ni affichées, et aucun motif n'apparaît à l'écran
```

### CA-4 (alternatif) : Lignes SCHEDULED et CAPACITY
```gherkin
GIVEN une personne dont SCHEDULED vaut 40 h et dont les lignes lues font 32 h
WHEN l'import est contrôlé
THEN une anomalie « total planifié incohérent » est créée pour cette personne et cette semaine, sans bloquer les autres
```

### CA-5 (alternatif) : Identifiant inconnu
```gherkin
GIVEN un projet ou une personne sans correspondance
WHEN l'import est contrôlé
THEN la ligne est signalée comme anomalie (FR-020) et l'écran propose de la rattacher, sans créer l'objet
```

### CA-6 (nominal) : Rejeu à l'identique
```gherkin
GIVEN un export déjà importé
WHEN il est déposé une seconde fois
THEN le résultat est identique et aucune affectation n'est dupliquée (FR-021)
```

### CA-7 (erreur) : Fichier non conforme
```gherkin
GIVEN un fichier sans l'en-tête attendu, trop volumineux ou non CSV
WHEN il est déposé
THEN il est refusé avant toute écriture avec la première ligne fautive nommée, et aucune donnée de la personne n'est journalisée
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Application | `FloatPeopleSourceAdapter` implémente `SourceAdapter` (lot de type affectations et absences), correspondances et anomalies de l'US-004, rejeu idempotent |
| Infrastructure | Analyseur du préambule, de l'en-tête « 28 Dec 2026 » (anglais) et des lignes SCHEDULED, CAPACITY, vides ; taille et type vérifiés avant lecture |
| UI (Twig / Live Components) | Écran Imports : carte « Float (export CSV) » avec dépôt, résumé (organisation, date d'export, semaines, personnes, affectations, absences, anomalies), fraîcheur |
| API (API Platform) | `POST /api/v1/imports` accepte la source `float-people`, mêmes handlers et voter que l'écran, RFC 9457 |
| Sécurité | Fichier traité comme non fiable : taille maximale, aucune formule interprétée, aucune donnée personnelle dans les journaux, fichier supprimé après import |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Le port et le CSV commun existent (`CsvSourceAdapter`, `DeposerFichierHandler`, `ImporterLotHandler`) ; `fixtures/float` contient déjà des réponses fictives de l'API, à conserver pour l'adaptateur API. ADR-015 à écrire en premier (amende ADR-010 et ADR-011). Le PO fournit l'export : aucun fichier réel n'est lu ni versionné.

## Comparaison à la maquette

Rapport : `var/mobile/comparaison/s9-i/rapport.md` (maquettes `imports-float-csv*`). L'outil ne lit que des pages en GET : les états résumé, refus et rejeu, qui dépendent d'un dépôt, sont vérifiés par Behat (`features/integration/float-people.feature`).

| Élément de la maquette | Livré | Écart admis et raison |
|---|---|---|
| Carte « Float (export CSV) », sous-titre, puce « Lecture seule » | Livré | Puce sous le sous-titre et non à droite du titre (composant Carte commun). |
| Zone de dépôt en pointillés avec nom, taille et date de lecture | Livré autrement | Champ fichier commun (« Parcourir ») ; pas de taille ni d'heure de lecture. |
| Consignes (8 h = 1 j, lundi, Task ignorée, fichier supprimé) | Livré | Taille maximale 10 Mo (valeur du dépôt commun) au lieu de 5 Mo. |
| Bloc « Lecture du fichier » et bouton « Appliquer l'import » | Livré autrement | Pas d'étape de confirmation : le dépôt lance l'import (conserver le fichier entre deux requêtes serait une fonction en plus) ; bouton « Importer l'export ». À arbitrer par le PO. |
| Résumé : organisation, date, période, personnes, affectations, absences, anomalies | Livré | Période écrite « du lundi … au dimanche … » ; ligne « Import » (état, liens de suivi) ajoutée. |
| Bandeau « Contrôle de la charge » | Livré autrement | Un bandeau par écart « total planifié incohérent » (SCHEDULED comparé aux lignes lues, ADR-015), sans capacité. |
| État refusé : bandeau et tableau des lignes fautives | Livré en partie | Bandeau d'alerte avec la première ligne fautive ; pas de tableau, le contenu d'une ligne n'est jamais reproduit (donnée personnelle). |
| État « Rejeu sans changement » | Livré | — |
| Carte « Écarts entre sources » | Non livré | Écran de la lane H. |
| Suivi des imports | Livré (existant) | Colonnes existantes (Reçu le, Type, Anomalies, Suivi). |
| Cartes « Float » (API) et « Déposer un fichier » | Conservées | Absentes de la maquette ; elles servent l'API Float (désactivée) et les autres sources. |
| Mobile 375 px | Livré | Vérifié par `Tools/verifier-mobile.sh`. |
