# Spécification technique — Pilotage de La Fabrique, prototype (lot 0)

## Informations sur le document

| Champ | Valeur |
|-------|-------|
| **Projet** | fabric2 — Pilotage de La Fabrique |
| **Version** | 0.1 |
| **Date** | 2026-12-28 |
| **Auteur** | Équipe projet (une personne), rédaction assistée |
| **PRD associé** | [PRD du prototype](./prd.md) |
| **Statut** | Brouillon |

---

## 1. Vue d'ensemble

### 1.1 Objectif

Décrire comment construire le prototype (lot 0) qui doit répondre aux questions PT-01 à PT-08 du cahier des charges
(CDC) : une application de pilotage des projets de La Fabrique qui relie les données importées (temps, staffing,
finances) aux saisies des chefs de projet, calcule les indicateurs du CDC §10 et présente des alertes expliquées.

### 1.2 Contexte

- Une seule personne développe ; le temps disponible par semaine n'est pas connu (PT-08 non estimable).
- Projet neuf : aucun code existant. Le dossier n'est pas encore un dépôt git.
- Données **fictives uniquement** (12 projets, 25 personnes, 6 mois) ; aucune donnée réelle de Conserto (NFR-013).
- Everwin n'a pas d'API publique documentée : l'import par fichier CSV est la voie normale (ADR-004).
- Démonstration sur Railway, acceptable uniquement pour des données fictives (ADR-005).

### 1.3 Objectifs

- Prouver la chaîne import → correspondance → calcul → alerte → décision sur le jeu fictif (PT-01, PT-02, PT-04, PT-05).
- Poser l'architecture du lot 1 : modules, formules uniques, droits uniques écran/API, format commun des connecteurs.
- Tenir les cibles : accueil < 2 s (p95), API < 200 ms (p95), WCAG 2.2 AA, couverture ≥ 80 %.

### 1.4 Hors objectifs

- Connexion d'entreprise (OIDC, double authentification) : interface prête, implémentation au lot 1 (NFR-010).
- Connecteurs Everwin et GitLab, SharePoint, Salesforce, données RH (lots 1 à 4).
- Hébergement de production et données réelles (D3, ADR-005).
- Haute disponibilité, mise à l'échelle horizontale.

### 1.5 Correspondance avec les exigences

Chaque exigence du PRD est rattachée au module qui la porte. Les FR P2 (lot 1) ne sont que rattachées : leur
conception détaillée est faite après la décision de lancer.

| Exigence | Priorité | Module | Composant principal |
|----------|----------|--------|---------------------|
| FR-001 Liste de mes projets | P0 | Projet | `ListerMesProjets` (requête) + `ProjetVoter` |
| FR-002 Vendu, consommé, RAF, atterrissage | P0 | Statistiques | `Atterrissage`, `Derive` (formules) |
| FR-003 Saisie du reste à faire | P0 | Projet | `SaisirResteAFaire` (commande), `ResteAFaire` historisé |
| FR-004 Marges vendue et à terminaison | P0 | Statistiques | `MargeVendue`, `MargeATerminaison` |
| FR-005 Échéancier et alerte de facturation | P0 | Finance + Alertes | `Echeance`, règle `EcheanceNonFacturee` |
| FR-006 Staffing à 8 semaines | P0 | Staffing | `StaffingParSemaine` (requête) |
| FR-007 Point hebdomadaire prérempli | P0 | Suivi | `OuvrirPointHebdo` (préremplissage) |
| FR-008 Cotations et statut global | P0 | Suivi | `Cotation`, politique `JustificationStatut` |
| FR-009 Confiance dans le prochain jalon | P0 | Suivi + Projet | `PointHebdo.confiance`, `Jalon` (dérive de date) |
| FR-010 Fil de notes CP / DP | P0 | Suivi | `Note` (type, recherche plein texte PostgreSQL) |
| FR-011 Demande d'arbitrage | P0 | Suivi | `Arbitrage` (invariants cause/options/échéance) |
| FR-012 Accueil du profil | P0 | Presentation | `AccueilController` (CP / DP) |
| FR-013 Classement des alertes | P0 | Alertes | `ClassementAlertes` (gravité puis ancienneté) |
| FR-014 Explication des alertes | P0 | Alertes | `Alerte` (règle, valeur, seuil, lien d'action) |
| FR-015 Projet critique présenté comme décision | P0 | Alertes + Suivi | `DecisionsAPrendre` (requête DP) |
| FR-016 Rouge automatique | P0 | Alertes | règle `ConsommeSuperieurBudget`, `StatutCalcule` |
| FR-017 Activité à 4 semaines | P0 | Staffing + Statistiques | `ActiviteHebdo`, `TauxIntercontrat` |
| FR-018 Chiffres de la BU | P0 | Statistiques | `ChiffresBu` (TACE, CA, marge, TJM, carnet…) |
| FR-019 Profils simulés et droits | P0 | Acces | `ProfilSimule`, voters, tests écran + API |
| FR-020 Correspondance des identifiants | P0 | Integration | `Correspondance`, `Anomalie` |
| FR-021 Import rejouable | P0 | Integration | empreinte de lot, `upsert` par clé source |
| FR-022 Import CSV | P0 | Integration | `CsvSourceAdapter` → `LotImport` commun |
| FR-023 Thèmes clair et sombre | P0 | Presentation | design tokens, préférence stockée en base |
| FR-024 Graphiques et palettes | P0 | Presentation | contrôleur Stimulus ECharts + tableau de données |
| FR-030 Synthèse IA du point hebdomadaire | P1 | Ia | port `AssistantRedaction`, adaptateur désactivable |
| FR-031 Fraîcheur des données | P1 | Integration | `DernierImportParSource` (requête) |
| FR-032 Connecteur Float lecture seule | P1 | Integration | `FloatReadOnlyClient` (refus de tout verbe ≠ GET) |
| FR-040, FR-041, FR-042, FR-043, FR-044, FR-045, FR-046, FR-047 (PRJ-06, 07, 09, 10, 14, 15, 18, 19) | P2 | Projet, Suivi | lot 1 |
| FR-048, FR-049, FR-050, FR-051, FR-052 (ACC-02, 05 à 08) | P2 | Alertes, Presentation | lot 1 |
| FR-053, FR-054 (IA-02, IA-03) | P2 | Ia | lot 1 |
| FR-055, FR-056 (INT-03, INT-06) | P2 | Integration | lot 1 |
| FR-057, FR-058, FR-059 (DAS-01, 02, 05) | P2 | Statistiques, Presentation | lot 1 |
| FR-060 (DES-05) | P2 | Presentation | lot 1 |

| NFR | Réponse technique | Section |
|-----|-------------------|---------|
| NFR-001 Accueil < 2 s | faits quotidiens précalculés, requêtes indexées, pas d'appel externe en requête | 8 |
| NFR-002 API < 200 ms | lectures sur tables de faits, pagination, pas de N+1 (tests de nombre de requêtes) | 8 |
| NFR-003 Volume de conception | 50 personnes × 100 projets × 5 ans ≈ 9 M faits/jour max → partition annuelle possible | 3, 8 |
| NFR-004 Imports hors requêtes | Messenger Doctrine + Scheduler | 5.3 |
| NFR-010 Authentification | profils simulés, port `IdentityProvider` prêt pour OIDC | 7.1 |
| NFR-011 Autorisation | voters uniques, refus par défaut, mêmes tests écran et API | 7.2 |
| NFR-012 Masquage des totaux | `PolitiqueMasquage` appliquée dans les requêtes de lecture | 7.2 |
| NFR-013 Données fictives | jeu `fixtures/` généré, garde en CI contre les fichiers de données réelles | 7.3 |
| NFR-014 Chiffrement en transit, secrets | TLS (Railway / Caddy), variables d'environnement, aucun secret dans le dépôt | 7.3 |
| NFR-015 Analyse des dépendances et de l'image | `composer audit`, Trivy, SBOM en CI | 10.2 |
| NFR-016 Garde-fous IA | pseudonymisation, chiffres hors modèle, journal et plafond, coupure | 7.5 |
| NFR-020 Formule unique | une classe par indicateur §10, tests à 100 % | 5.1 |
| NFR-021 Historisation | colonnes `saisi_par`, `saisi_le` ; tables d'historique en ajout seul | 3 |
| NFR-022 Modules, image unique, migrations | ADR-001, Dockerfile multi-étapes, Doctrine Migrations | 5, 10 |
| NFR-023 Qualité | PHPStan max, PER-CS 3.0, couverture ≥ 80 %, Infection | 9 |
| NFR-024 Pile | voir 2.3 | 2.3 |
| NFR-025 API complète, OpenAPI | API Platform, test de parité écran/API | 4 |
| NFR-030 à NFR-033 Accessibilité | composants Twig accessibles, libellés de statut, tableau sous graphique, mise en page 1 440 px | 5.2 |
| NFR-040 Français | locale `fr_FR`, `IntlNumberFormatter`, montants en € | 5.2 |

---

## 2. Architecture Overview

L'architecture du système est un **monolithe modulaire** Symfony (ADR-001) : une seule application, un seul
déploiement, découpée en modules qui suivent les domaines du CDC §13. Chaque module respecte une structure
hexagonale (DDD) : le domaine contient les entités, les objets valeur, les règles et les ports (interfaces) ; la couche
application contient les commandes et requêtes (CQRS léger, Messenger) ; l'infrastructure implémente les ports
(Doctrine, CSV, HTTP Float, IA) ; la présentation expose les mêmes cas d'usage par deux canaux, l'interface Twig avec
Live Components (ADR-002) et l'API REST d'API Platform. Les deux canaux appellent les mêmes handlers et passent par les
mêmes voters : c'est ce qui garantit l'identité des droits et des règles (API-01, API-02).

Les données externes entrent uniquement par le module Integration, qui transforme chaque source dans un **format
commun** (lot source → validation → correspondance → anomalies) avant de publier des événements de domaine (ADR-004).
Les imports tournent en tâche de fond (Messenger, transport Doctrine sur PostgreSQL) et ne bloquent jamais une
requête utilisateur. Après chaque import ou saisie, le module Statistiques recalcule les **faits quotidiens** par
projet et par personne (ADR-003), puis le module Alertes évalue les règles et les seuils du CDC §10. Les écrans lisent
ces faits précalculés, ce qui tient la cible de 2 secondes. PostgreSQL est l'unique service de données : base,
file de messages et cache.

### 2.1 Diagramme de contexte système (C4 niveau 1)

```mermaid
C4Context
    title Contexte — Pilotage de La Fabrique (prototype)
    Person(cp, "Chef de projet (P-001)", "Suit ses projets, saisit RAF et point hebdo")
    Person(dp, "Directeur (P-002)", "Arbitre, suit la BU")
    Person(admin, "Administrateur (P-004)", "Importe et relie les données")
    System(app, "Pilotage de La Fabrique", "Application web et API")
    System_Ext(csv, "Fichiers CSV", "Exports Everwin / Float au format commun (fictifs)")
    System_Ext(float, "Float", "API staffing, lecture seule (P1, test à part)")
    System_Ext(ia, "Fournisseur d'IA", "Synthèse du point hebdo (P1, D8 non tranché)")
    Rel(cp, app, "Utilise", "HTTPS")
    Rel(dp, app, "Utilise", "HTTPS")
    Rel(admin, app, "Dépose des imports", "HTTPS")
    Rel(app, csv, "Lit")
    Rel(app, float, "GET uniquement", "HTTPS")
    Rel(app, ia, "Texte pseudonymisé", "HTTPS")
```

Détail : [architecture/c4-context.md](./architecture/c4-context.md).

### 2.2 Diagramme de conteneurs (C4 niveau 2)

```mermaid
C4Container
    title Conteneurs — prototype
    Person(user, "Utilisateur", "CP, DP, administrateur")
    Container_Boundary(b, "Railway (démonstration, données fictives)") {
        Container(web, "Application web", "FrankenPHP 1.14, Symfony 8.2", "Twig + Live Components, API Platform")
        Container(worker, "Worker", "Même image, messenger:consume", "Imports, recalcul des faits, alertes, Scheduler")
        ContainerDb(db, "PostgreSQL", "PostgreSQL 17", "Données, file Messenger, cache")
    }
    System_Ext(float, "Float API", "Lecture seule")
    System_Ext(ia, "Fournisseur d'IA", "Désactivable")
    Rel(user, web, "HTTPS")
    Rel(web, db, "SQL")
    Rel(worker, db, "SQL, LISTEN/NOTIFY")
    Rel(worker, float, "GET")
    Rel(web, ia, "Proposition de synthèse")
```

Détail et niveau composant : [c4-container.md](./architecture/c4-container.md), [c4-component.md](./architecture/c4-component.md).

### 2.3 Stack technique

| Couche | Technologie | Justification |
|-------|------------|---------------|
| Langage | PHP 8.6 | CDC §13 ; dépréciations 8.6 traitées en erreur en CI |
| Framework | Symfony 8.2 | maintenu jusqu'à fin juillet 2027 ; montée vers 8.4 LTS prévue |
| Serveur | FrankenPHP 1.14 (Caddy) | PHP 8.6 par défaut ; repli `1.14-php8.5` documenté |
| API | API Platform 5, OpenAPI 3.1 | contrat publié à chaque livraison ; compatibilité PHP 8.6 à vérifier avant le sprint 1 |
| ORM et migrations | Doctrine ORM 3, Doctrine Migrations | migrations versionnées (NFR-022) |
| Base de données | PostgreSQL 17 | aussi file Messenger et cache (pas de redis ni apcu pour PHP 8.6) |
| File et planification | Symfony Messenger (transport Doctrine), Scheduler | imports hors requêtes (NFR-004) |
| Interface | Twig, Stimulus, Symfony UX Live Components, AssetMapper | rapidité pour une personne (ADR-002), sans chaîne Node |
| Graphiques | Apache ECharts (Apache 2.0) | cartes de chaleur, séries longues, module ARIA |
| Tests | PHPUnit, Behat, Infection, Zenstruck Foundry | TDD, Gherkin des stories, tests de mutation |
| Qualité | PHPStan niveau max, PHP-CS-Fixer (PER-CS 3.0), hadolint | règles du projet |
| Conteneurs | Docker, Docker Compose en local | même image de la recette à la production |
| CI | GitHub Actions (selon D2) | PHPStan, tests, audit, scan d'image |

---

## 3. Data Model

Le modèle de données couvre les entités du lot 0. Les tables sont regroupées par module ; un module ne lit les tables
d'un autre module que par une requête applicative publiée (pas de jointure Doctrine entre modules, sauf sur les
identifiants). Le schéma complet, avec types, index et contraintes, est dans [architecture/erd.md](./architecture/erd.md).

### 3.1 Diagramme entité-relation

```mermaid
erDiagram
    CLIENT ||--o{ PROJET : commande
    PROJET ||--o{ LOT : contient
    PROJET ||--o{ JALON : planifie
    LOT ||--o{ RESTE_A_FAIRE : "historise"
    PROJET ||--o{ ECHEANCE : facture
    COLLABORATEUR }o--|| PROFIL : "a pour profil"
    COLLABORATEUR ||--o{ AFFECTATION : "est affecte"
    PROJET ||--o{ AFFECTATION : mobilise
    COLLABORATEUR ||--o{ TEMPS : declare
    PROJET ||--o{ TEMPS : consomme
    COLLABORATEUR ||--o{ ABSENCE : pose
    PROJET ||--o{ POINT_HEBDO : suivi
    POINT_HEBDO ||--|{ COTATION : comprend
    PROJET ||--o{ NOTE : documente
    PROJET ||--o{ ARBITRAGE : demande
    PROJET ||--o{ ALERTE : declenche
    SOURCE ||--o{ IMPORT : alimente
    IMPORT ||--o{ ANOMALIE : signale
    SOURCE ||--o{ CORRESPONDANCE : relie
    PROJET ||--o{ FAIT_QUOTIDIEN_PROJET : agrege
```

### 3.2 Schéma de base de données

Principes communs à toutes les tables :

- Identifiants UUID v7 (ordonnés dans le temps), générés par le domaine.
- Montants en `numeric(14,2)` et jours en `numeric(8,2)` ; jamais de flottant pour l'argent.
- Toute valeur saisie porte `saisi_par` (identifiant du profil) et `saisi_le` (`timestamptz`) (NFR-021).
- Les historiques (`reste_a_faire`, `cotation`, `seuil`) sont en ajout seul : on n'écrase pas une valeur passée.
- Les données importées portent `source_id` et `cle_source` avec une contrainte d'unicité `(source_id, cle_source)`,
  base de l'idempotence des imports (FR-021).

Tables principales du lot 0 (détail des colonnes dans l'ERD) : `client`, `projet`, `lot`, `jalon`, `reste_a_faire`,
`echeance`, `collaborateur`, `profil`, `cout_profil`, `affectation`, `temps`, `absence`, `point_hebdo`, `cotation`,
`note`, `arbitrage`, `alerte`, `seuil`, `source`, `import`, `anomalie`, `correspondance`,
`fait_quotidien_projet`, `fait_quotidien_personne`, `preference_utilisateur`, `appel_ia` (P1, décrite dans security.md § 6).

### 3.3 Stratégie de migration des données

- Projet neuf : pas de reprise. Le jeu fictif est chargé par une commande `app:fixtures:charger` (Foundry), rejouable.
- Chaque évolution du schéma passe par une migration Doctrine versionnée, réversible, relue en revue.
- `auto_setup` du transport Messenger désactivé en production : sa table est créée par migration.
- Les faits quotidiens sont **recalculables** à partir des données sources : une commande `app:statistiques:recalculer`
  reconstruit une période, ce qui permet de corriger une formule sans migration de données.

---

## 4. Conception de l'API

API REST générée par API Platform, préfixe `/api/v1`, formats JSON-LD et JSON. Le contrat OpenAPI est exporté à chaque
livraison (`api:openapi:export`) et versionné dans le dépôt (NFR-025). Détail complet : [architecture/api.md](./architecture/api.md).

### 4.1 Endpoints REST

#### Authentification

| Méthode | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/session` | Ouvre une session avec un profil simulé (prototype uniquement, désactivé hors `dev`/`demo`) |
| DELETE | `/api/v1/session` | Ferme la session et invalide le cookie |
| GET | `/api/v1/moi` | Profil courant, droits, préférences |

#### Ressources

| Méthode | Endpoint | Exigence | Droits |
|--------|----------|----------|--------|
| GET | `/api/v1/projets` | FR-001 | CP : ses projets ; DP : tous |
| GET | `/api/v1/projets/{id}` | FR-002, FR-004 | `PROJET_VOIR` |
| GET | `/api/v1/projets/{id}/indicateurs` | FR-002, FR-004 | `PROJET_VOIR`, masquage NFR-012 |
| POST | `/api/v1/lots/{id}/restes-a-faire` | FR-003 | `PROJET_PILOTER` |
| GET | `/api/v1/projets/{id}/echeances` | FR-005 | `PROJET_VOIR` |
| GET | `/api/v1/projets/{id}/staffing?semaines=8` | FR-006 | `PROJET_VOIR` |
| GET | `/api/v1/projets/{id}/points-hebdo/nouveau` | FR-007 | `PROJET_PILOTER` |
| POST | `/api/v1/projets/{id}/points-hebdo` | FR-007 à FR-009 | `PROJET_PILOTER` |
| GET, POST | `/api/v1/projets/{id}/notes` | FR-010 | `PROJET_VOIR` / `PROJET_ANNOTER` |
| POST | `/api/v1/projets/{id}/arbitrages` | FR-011 | `PROJET_PILOTER` |
| POST | `/api/v1/arbitrages/{id}/reponse` | FR-011 | `ARBITRER` (DP) |
| GET | `/api/v1/accueil` | FR-012, FR-015, FR-017, FR-018 | selon profil |
| GET | `/api/v1/alertes` | FR-013, FR-014 | périmètre du profil |
| GET | `/api/v1/alertes/{id}` | FR-014 | périmètre du profil |
| POST | `/api/v1/imports` | FR-020 à FR-022 | `IMPORTER` (administrateur) |
| GET | `/api/v1/imports/{id}`, `/api/v1/imports/{id}/anomalies` | FR-020 | `IMPORTER` |
| GET, PUT | `/api/v1/correspondances` | FR-020 | `IMPORTER` |
| GET | `/api/v1/sources/fraicheur` | FR-031 | authentifié |
| PUT | `/api/v1/moi/preferences` | FR-023, FR-024 | soi-même |
| POST | `/api/v1/points-hebdo/{id}/synthese` | FR-030 | `PROJET_PILOTER`, fonction activée |

### 4.2 Exemples de requêtes et réponses

#### POST /api/v1/lots/{id}/restes-a-faire

Requête :

```json
{ "jours": "12.50", "profil": "developpeur-senior", "commentaire": "Recette décalée d'une semaine" }
```

Réponse `201 Created` :

```json
{
  "id": "0194f1c2-7a3e-7c11-9a2b-5c6d7e8f9012",
  "lot": "/api/v1/lots/0194f1c2-...",
  "jours": "12.50",
  "saisiPar": "cp-camille",
  "saisiLe": "2026-12-28T09:30:00+01:00",
  "atterrissageJours": "142.50",
  "deriveJours": "7.50"
}
```

### 4.3 Codes d'erreur

Toutes les erreurs suivent la RFC 9457 (`application/problem+json`), sans trace d'exécution ni détail interne.

| Code | Cas | Exemple de `type` |
|------|-----|-------------------|
| 400 | Requête mal formée | `/problemes/requete-invalide` |
| 401 | Pas de session | `/problemes/non-authentifie` |
| 403 | Droit refusé (même réponse qu'à l'écran) | `/problemes/acces-refuse` |
| 404 | Ressource inconnue **ou** hors périmètre du profil, quand l'existence même est sensible | `/problemes/introuvable` |
| 409 | Import déjà en cours pour la source | `/problemes/import-en-cours` |
| 422 | Règle métier violée (justification manquante, arbitrage incomplet) avec `violations[]` | `/problemes/regle-metier` |
| 429 | Limite de débit atteinte | `/problemes/trop-de-requetes` |

### 4.4 Limitation de débit

Symfony RateLimiter (stockage cache PostgreSQL) : 300 requêtes par minute par session sur l'API, 5 imports par heure
par administrateur, 20 synthèses IA par jour par profil (plafond IAG-05).

---

## 5. Component Design

### 5.1 Backend Components

#### Architecture de la couche de services

```
src/
├── Projet/          Domain/ Application/ Infrastructure/ Presentation/
├── Suivi/           point hebdo, cotation, note, arbitrage
├── Staffing/        collaborateur, profil, affectation, temps, absence
├── Finance/         échéance, coût par profil
├── Integration/     source, import, correspondance, anomalie, adaptateurs CSV et Float
├── Statistiques/    formules §10, faits quotidiens, chiffres BU
├── Alertes/         règles, seuils, classement
├── Acces/           profils simulés, voters, politique de masquage
├── Ia/              port AssistantRedaction, adaptateurs (P1)
└── Shared/          objets valeur communs (Jours, Montant, Periode, Identifiant), horloge
```

Chaque module : `Domain` (aucune dépendance à Symfony ni Doctrine), `Application` (commandes, requêtes, handlers
Messenger), `Infrastructure` (dépôts Doctrine, adaptateurs), `Presentation` (contrôleurs Twig, ressources API
Platform, Live Components). Deptrac vérifie en CI que `Domain` ne dépend que de `Shared\Domain`.

#### Services principaux

| Composant | Module | Rôle |
|-----------|--------|------|
| `Formule` (une classe par indicateur §10 : `Atterrissage`, `Derive`, `Avancement`, `CaProduitForfait`, `MargeVendue`, `MargeATerminaison`, `TauxIntercontrat`, `Tace`, `CarnetCommandes`, `TjmRealise`…) | Statistiques | Formule unique, pure, testée à 100 % (NFR-020) |
| `RecalculerFaits` | Statistiques | Recalcule les faits quotidiens d'un projet ou d'une personne après un événement |
| `EvaluerRegles` | Alertes | Applique les seuils (orange/rouge) aux faits, crée ou clôt des alertes (règles, seuils par défaut et cycle de vie : ADR-008) |
| `StatutCalcule` | Alertes | Rouge imposé par un seuil critique, qu'aucune saisie ne masque (FR-016) |
| `ImporterLot` | Integration | Validation → correspondance → anomalies → écriture idempotente |
| `SourceAdapter` (port) | Integration | `CsvSourceAdapter` (P0), `FloatReadOnlyClient` (P1) |
| `ProjetVoter`, `BuVoter`, `ImportVoter` | Acces | Droits uniques écran et API, refus par défaut |
| `PolitiqueMasquage` | Acces | Masque un total qui révélerait le coût d'une personne (NFR-012) |
| `AssistantRedaction` (port) | Ia | Proposition de synthèse, pseudonymisation, journal, plafond (P1) |
| `Horloge` (port) | Shared | Temps injecté, tests déterministes |

### 5.2 Frontend Components

#### Hiérarchie des composants

```
base.html.twig (thème, navigation, zone d'annonces ARIA)
├── Accueil CP / Accueil DP
│   ├── AlertesPrioritaires (5 max, lien vers la liste)        FR-012, FR-013
│   ├── DecisionsAPrendre (DP)                                 FR-015
│   ├── ActiviteQuatreSemaines (DP, graphique + tableau)       FR-017
│   └── ChiffresBu (DP, tuiles avec cible)                     FR-018
├── ListeProjets (triable par dérive)                          FR-001
├── FicheProjet
│   ├── Indicateurs (vendu, consommé, RAF, atterrissage, marges) FR-002, FR-004
│   ├── SaisieResteAFaire (Live Component)                     FR-003
│   ├── Echeancier                                             FR-005
│   ├── Staffing8Semaines                                      FR-006
│   └── FilNotes                                               FR-010
├── PointHebdo (Live Component, utilisable sur mobile)         FR-007 à FR-009, FR-030
├── DemandeArbitrage                                           FR-011
├── DetailAlerte                                               FR-014
└── Imports (dépôt CSV, anomalies, correspondances)            FR-020 à FR-022, FR-031
```

Composants Twig partagés : `Statut` (libellé + forme, jamais la couleur seule, NFR-031), `Graphique` (contrôleur
Stimulus ECharts, thème clair par défaut, tableau de données accessible dessous, NFR-032), `Montant`, `Jours`, `Date`
(format français, NFR-040). Les maquettes `design/maquettes/*.html` et `design/theme.css` sont la référence visuelle ;
leurs variables CSS deviennent les design tokens (FR-023, FR-024).

#### Gestion d'état

L'état vit sur le serveur. Les Live Components rendent à nouveau leur fragment après chaque action ; Stimulus ne gère
que l'interaction locale (thème, graphiques). La préférence de thème est stockée en base (`preference_utilisateur`)
et appliquée au rendu, ce qui évite le flash et la dépendance au mode du système (FR-023).

### 5.3 Infrastructure Components

| Composant | Rôle |
|-----------|------|
| Application web (FrankenPHP) | Sert l'interface et l'API ; mode worker FrankenPHP activé après mesure |
| Worker Messenger | `messenger:consume async scheduler_default`, même image, processus séparé |
| Scheduler | Import Float planifié (P1), recalcul nocturne de contrôle des faits, relance des points hebdo manquants |
| PostgreSQL | Données, transport Messenger (LISTEN/NOTIFY), cache `DoctrineDbalAdapter`, limiteur de débit |
| Stockage des fichiers importés | Volume local en démonstration ; fichiers supprimés après traitement (pas de conservation de CSV) |

---

## 6. Points d'intégration

### 6.1 Services externes

| Service | Usage | Accès | Garde-fou |
|---------|-------|-------|-----------|
| Fichiers CSV (format commun) | Temps, affectations, échéances, absences, coûts par profil | dépôt par l'administrateur | validation de schéma, taille max 10 Mo |
| Float API | Affectations (P1, PT-03) | jeton Bearer en variable d'environnement | client qui refuse tout verbe ≠ GET avant l'envoi |
| Fournisseur d'IA | Synthèse (P1, PT-07) | clé en variable d'environnement | désactivable, pseudonymisé, plafonné, D8 non tranché |

### 6.2 Services internes

Aucun : application unique. Les modules communiquent par requêtes applicatives et événements de domaine.

### 6.3 Architecture pilotée par les événements

Les événements de domaine sont publiés sur le bus Messenger. Les traitements lourds (recalcul, alertes) sont
asynchrones ; l'écran affiche « calcul en cours » au besoin, avec la date de fraîcheur (FR-031).

#### Événements publiés

| Événement | Émetteur | Consommateurs |
|-----------|----------|---------------|
| `ImportTermine` | Integration | Statistiques (recalcul des périodes touchées) |
| `ResteAFaireSaisi` | Projet | Statistiques |
| `PointHebdoEnregistre` | Suivi | Alertes (statut, confiance, dérive de jalon) |
| `FaitsRecalcules` | Statistiques | Alertes |
| `ArbitrageDemande` | Suivi | notification au DP (écran d'accueil) |
| `AlerteOuverte`, `AlerteClose` | Alertes | Accueil (invalidation du cache) |

---

## 7. Security Considerations

La sécurité est détaillée dans [architecture/security.md](./architecture/security.md) ; synthèse ci-dessous.

### 7.1 Authentification

- Prototype : choix d'un profil simulé (CP ou DP, plus un administrateur) sur une page de connexion de démonstration,
  disponible uniquement dans les environnements `dev` et `demo`. Session serveur, cookie `HttpOnly`, `Secure`,
  `SameSite=Lax`, expiration après 30 minutes d'inactivité, invalidation à la déconnexion.
- Port `IdentityProvider` : le lot 1 branche la connexion d'entreprise OIDC avec double authentification (SEC-01)
  sans toucher aux voters. Pas de JWT au prototype : l'interface et l'API partagent la session (même origine).
- Protection CSRF sur tous les formulaires et sur les appels API qui modifient l'état.

### 7.2 Autorisation

- Voters Symfony uniques par ressource, **refus par défaut** ; aucune vérification de droit dans les gabarits seuls.
- Mêmes voters pour les contrôleurs Twig, les Live Components et les opérations API Platform (`security:` sur chaque
  opération et filtrage par extension Doctrine pour les collections).
- `PolitiqueMasquage` : un total calculé sur moins de 3 personnes, ou qui permettrait par différence de déduire un
  coût individuel, est remplacé par « masqué » pour le CP (NFR-012, D5).
- Chaque droit est couvert par un test exécuté sur les deux canaux (FR-019).

### 7.3 Protection des données

- Données fictives uniquement ; un contrôle CI refuse tout fichier de données hors `fixtures/` et `tests/`.
- TLS assuré par Railway ou Caddy ; HSTS. Secrets en variables d'environnement, jamais dans le dépôt (`.env` sans valeur
  réelle, `secrets:` Symfony non utilisés en démonstration).
- Aucun nom, coût individuel, jeton ni contenu de note dans les journaux.

### 7.4 Parades face à l'OWASP Top 10

| Risque (2025) | Parade |
|---------------|--------|
| A01 Contrôle d'accès | voters, refus par défaut, tests écran et API, client Float sans écriture, pas d'URL fournie par l'utilisateur (SSRF) |
| A02 Mauvaise configuration | `APP_DEBUG=0` hors `dev`, erreurs génériques RFC 9457, en-têtes de sécurité (CSP, nosniff, DENY, HSTS, Referrer-Policy, COOP/COEP/CORP, Permissions-Policy) |
| A03 Chaîne d'approvisionnement | `composer.lock` et image épinglés, `composer audit`, Trivy, SBOM CycloneDX |
| A04 Cryptographie | TLS 1.3, pas de mot de passe au prototype ; Argon2id au lot 1 si comptes locaux |
| A05 Injection | Doctrine paramétré, validation des entrées et des CSV, Twig avec échappement automatique |
| A06 Conception | modélisation des menaces dans security.md, limitation de débit |
| A07 Authentification | sessions courtes, invalidation, OIDC + MFA au lot 1 |
| A08 Intégrité | CI protégée, image construite une fois et promue |
| A09 Journalisation | journal des événements de sécurité (refus, imports, appels IA) sans données personnelles |
| A10 Conditions exceptionnelles | gestionnaire d'erreurs unique, échec d'import en transaction, jamais de trace exposée |

### 7.5 Garde-fous IA (FR-030, NFR-016)

Le texte envoyé au modèle ne contient que le contenu du point hebdo, avec noms remplacés par des codes ; aucun chiffre
n'est produit par le modèle (les chiffres de la synthèse sont insérés par l'application) ; la proposition est marquée
« proposition, à valider » et n'est publiée qu'après validation du CP ; chaque appel est journalisé (`appel_ia` :
profil, date, taille, durée, sans contenu) avec un plafond quotidien ; un indicateur de configuration coupe la fonction.

---

## 8. Performance et scalabilité

### 8.1 Exigences de performance

| Mesure | Cible | Moyen |
|--------|-------|-------|
| Accueil et écrans (p95) | < 2 s | lecture des faits quotidiens, ≤ 15 requêtes SQL par page |
| API (p95, jeu fictif) | < 200 ms | index, pagination (30 par page), pas de N+1 |
| Import CSV de 10 000 lignes | < 60 s, hors requête | traitement par paquets de 500, transaction par paquet |
| Recalcul des faits d'un projet sur 6 mois | < 5 s | requêtes ensemblistes SQL |

### 8.2 Stratégie de cache

- Faits quotidiens : le « cache » principal est la table de faits elle-même, recalculée sur événement.
- Cache applicatif Symfony sur PostgreSQL pour les chiffres BU et l'accueil DP, clés étiquetées par projet,
  invalidées par `FaitsRecalcules` et `AlerteOuverte`/`AlerteClose`.
- Pas de cache HTTP partagé : toutes les pages dépendent du profil (`Cache-Control: private, no-store`).

### 8.3 Stratégie de mise à l'échelle

Le volume de référence (50 personnes, 100 projets, 5 ans) tient sur une seule instance PostgreSQL. Les tables de faits
sont indexées sur `(projet_id, jour)` et `(collaborateur_id, jour)` ; un partitionnement annuel est possible sans
changement applicatif si le volume réel le demande. Le worker peut être dupliqué : les messages sont idempotents.

---

## 9. Testing Strategy

TDD obligatoire (Red → Green → Refactor), couverture globale ≥ 80 %, et **100 % des formules et des droits**.
Les tests s'exécutent dans Docker (`docker compose exec php ...`), avec une horloge injectée (aucun `sleep`).

### 9.1 Tests unitaires

- Domaine pur : formules §10 (cas nominaux, divisions par zéro, arrondis), invariants (arbitrage complet, justification
  de statut, rouge imposé), règles d'alerte et seuils, politique de masquage.
- Tests paramétrés sur les tableaux de seuils du CDC (orange/rouge) pour chaque règle.
- Infection (tests de mutation) sur `*/Domain` : MSI ≥ 80 %.

### 9.2 Tests d'intégration

- Dépôts Doctrine sur PostgreSQL réel (conteneur de test), migrations appliquées depuis zéro.
- Import : même CSV importé deux fois → résultat identique (FR-021) ; identifiant inconnu → anomalie (FR-020) ;
  adaptateur CSV et adaptateur de test produisent le même `LotImport` (FR-022).
- `FloatReadOnlyClient` : tout verbe ≠ GET lève une exception avant l'envoi, vérifié avec un client HTTP simulé (FR-032).
- Droits : chaque voter testé par l'écran **et** par l'API avec les deux profils (FR-019), test de parité qui échoue si
  une action d'écran n'a pas d'opération API (API-01).

### 9.3 Tests E2E

- Behat (Gherkin des user stories) avec le navigateur Panther pour les parcours : connexion CP → accueil → fiche →
  saisie RAF → atterrissage recalculé ; DP → décision à prendre → réponse à l'arbitrage.
- Contrôles d'accessibilité automatisés (axe-core) sur chaque écran du prototype ; vérification manuelle au clavier.

### 9.4 Tests de performance

- Test de charge léger (k6, 10 utilisateurs) sur l'accueil et l'API avec le jeu fictif, plus un jeu au volume de
  référence généré (100 projets, 5 ans) ; échec de la CI nocturne si p95 > 2 s ou > 200 ms.
- Test du nombre de requêtes SQL par page (profileur Symfony en test).

### 9.5 Pyramide des tests

```
        /\        E2E Behat/Panther  ~10 %
       /  \
      /----\      Intégration (Doctrine, HTTP, droits)  ~20 %
     /      \
    /--------\    Unitaires (domaine, formules, règles)  ~70 %
```

---

## 10. Déploiement

### 10.1 Environnements

| Environnement | Hébergement | Données | Usage |
|---------------|-------------|---------|-------|
| `dev` | Docker Compose local | jeu fictif | développement |
| `test` | conteneurs CI | jeu fictif généré par test | CI |
| `demo` | Railway (web + worker + PostgreSQL) | jeu fictif | démonstration du prototype (ADR-005) |
| `prod` | à trancher (D3) | réelles | hors prototype |

### 10.2 Pipeline CI/CD

1. Lint : PHP-CS-Fixer (PER-CS 3.0), `lint:twig`, `lint:container`, hadolint, contrôle des fichiers de données.
2. Analyse statique : PHPStan niveau max, Deptrac (frontières des modules).
3. Tests : unitaires, intégration (PostgreSQL), Behat ; couverture ≥ 80 % ; Infection sur le domaine.
4. Sécurité : `composer audit`, scan de l'image (Trivy), SBOM CycloneDX (NFR-015).
5. Construction de l'image multi-étapes (FrankenPHP, utilisateur non root), une fois, étiquetée par commit.
6. Export du contrat OpenAPI et comparaison avec la version précédente (rupture signalée).
7. Déploiement sur `demo` (Railway) depuis `main` : migrations Doctrine puis bascule.

### 10.3 Stratégie de retour arrière

Redéploiement de l'image précédente sur Railway. Les migrations sont réversibles ; une migration destructive est
découpée en deux livraisons (ajout, puis suppression). Le jeu fictif peut être rechargé à tout moment.

---

## 11. Supervision et observabilité

### 11.1 Journalisation

Monolog au format JSON sur la sortie standard, avec identifiant de requête. Journalisés : erreurs, refus d'accès,
imports (source, nombre de lignes, anomalies), appels IA (sans contenu). Jamais : noms, coûts, jetons, contenu des notes.
Les journaux Railway sont stockés hors UE : acceptable uniquement pour des données fictives (ADR-005).

### 11.2 Métriques

Durée des requêtes (p95), durée et volume des imports, taille de la file Messenger, nombre d'alertes ouvertes,
échecs de messages. Exposées par un point `/sante` (état de la base et de la file) et les journaux.

### 11.3 Alertes

En démonstration : notification Railway sur échec de déploiement et sur redémarrages répétés ; message en échec
dans la file d'échec Messenger visible sur l'écran Imports. Supervision de production à définir avec l'hébergeur (D3).

---

## 12. Décisions techniques (ADR)

| ADR | Décision | Statut |
|-----|----------|--------|
| [ADR-001](../docs/adr/ADR-001-monolithe-modulaire.md) | Application unique découpée en modules | Accepté |
| [ADR-002](../docs/adr/ADR-002-interface-twig-live-components.md) | Interface Twig + Live Components, API complète en parallèle | Accepté |
| [ADR-003](../docs/adr/ADR-003-faits-quotidiens.md) | Modèle de statistiques séparé, faits quotidiens | Accepté |
| [ADR-004](../docs/adr/ADR-004-format-commun-connecteurs.md) | Format commun des connecteurs, CSV d'abord | Accepté |
| [ADR-005](../docs/adr/ADR-005-hebergement.md) | Railway pour la démonstration, production à trancher | Proposé |

---

## 13. Dépendances et risques

### 13.1 Dépendances techniques

| Dépendance | État | Action |
|------------|------|--------|
| API Platform 5 × PHP 8.6 | non confirmé | vérifier la matrice CI d'`api-platform/core` avant le sprint 1 ; repli PHP 8.5 |
| Symfony UX Live Components × PHP 8.6 | non vérifié | même vérification |
| Hébergement du dépôt et CI (D2) | proposé | GitHub Actions par défaut |
| Format réel des exports Everwin (PT-01) | inconnu | le format commun absorbe l'écart ; test sur 3 projets réels hors dépôt |
| Fournisseur d'IA (D8) | à trancher | FR-030 reste désactivée sans fournisseur |

### 13.2 Risques techniques

| Risque | Impact | Probabilité | Mitigation |
|--------|--------|-------------|------------|
| Extensions ou bibliothèques incompatibles PHP 8.6 | Moyen | Moyenne | image de repli PHP 8.5, CI sur les deux versions au sprint 1 |
| Formules §10 non validées par la finance | Élevé | Moyenne | une classe par formule, faits recalculables sans migration |
| Masquage des totaux contourné par différence | Élevé | Faible | politique centralisée, tests de déduction |
| Dérive entre écran et API | Moyen | Moyenne | handlers et voters communs, test de parité API-01 |
| Lenteur des Live Components sur la fiche projet | Faible | Moyenne | composants petits, lecture des faits, mesure dès le sprint 1 |
| Journaux Railway hors UE | Élevé si données réelles | Faible (fictif) | données fictives seulement, ADR-005 |

---

## 14. Annexes

### 14.1 Glossaire

| Terme | Définition |
|-------|------------|
| RAF | Reste à faire, en jours, saisi par le CP par lot ou profil |
| Atterrissage | Consommé + RAF |
| Dérive | Atterrissage − budget révisé |
| Fait quotidien | Ligne précalculée par projet (ou personne) et par jour, base des écrans et des tendances |
| Format commun | Structure d'import unique (lot source, lignes, correspondances, anomalies) partagée par tous les connecteurs |
| TACE | Taux d'activité congés exclus |

### 14.2 Références

- [PRD](./prd.md), [personas](./personas.md), [analyse](./analysis/)
- Cahier des charges, §10 (indicateurs), §12 (accessibilité), §13 (socle technique)
- Maquettes : `design/maquettes/`, `design/theme.css`
- RFC 9457, OWASP Top 10:2025, WCAG 2.2

### 14.3 Historique des révisions

| Version | Date | Auteur | Modifications |
|---------|------|--------|---------------|
| 0.1 | 2026-12-28 | Équipe projet | Création à partir du PRD 0.1 |
