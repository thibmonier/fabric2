# Tâches — Sprint 3 (alignement sur les maquettes)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-026 | Compléter les maquettes manquantes dans la charte | 3 | 4 | 7h |
| US-027 | Fondations du front : polices, CSS par composant, Turbo | 5 | 7 | 12h |
| US-028 | Barre latérale conforme aux maquettes | 3 | 4 | 6h |
| US-029 | En-tête et menu utilisateur | 3 | 4 | 7h |
| US-030 | Composants de la charte | 5 | 5 | 11h |
| US-031 | Liste des projets conforme à la maquette | 8 | 6 | 15h |
| US-032 | Fiche projet conforme à la maquette | 8 | 6 | 15h |
| US-033 | Saisie du reste à faire en tableau unique | 5 | 5 | 12h |
| US-034 | Historique du reste à faire par lot | 3 | 3 | 5h |
| US-035 | Accueils chef de projet et directeur conformes aux maquettes | 5 | 5 | 11h |
| US-036 | Connexion, accueil administrateur, imports et correspondances dans la charte | 5 | 4 | 11h |
| US-037 | Mon compte | 3 | 4 | 6h |
| - | Tâches transverses | - | 0 | 0h |
| **Total** | | **56** | **57** | **118h** |

## US-026 : Compléter les maquettes manquantes dans la charte (Epic EPIC-005, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-068 | [DOC] | Lire la charte du canvas et inventorier les écrans à maquetter | 1h | - |
| TASK-069 | [FE-WEB] | Maquetter connexion, accueil administrateur, imports et correspondances | 3h | TASK-068 |
| TASK-070 | [FE-WEB] | Maquetter menu utilisateur, Mon compte et marge masquée | 2h | TASK-068 |
| TASK-071 | [REV] | Validation du PO et export dans design/maquettes | 1h | TASK-069, TASK-070 |

**Total estimé** : 7h

## US-027 : Fondations du front : polices, CSS par composant, Turbo (Epic EPIC-005, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-072 | [OPS] | Polices Plus Jakarta Sans auto-hébergées | 1,5h | - |
| TASK-073 | [FE-WEB] | Découper app.css en fichiers par composant | 2,5h | - |
| TASK-074 | [OPS] | Installer Symfony UX Turbo et charger importmap partout | 3h | TASK-073 |
| TASK-075 | [OPS] | Garde CI contre les styles inline | 1h | - |
| TASK-076 | [DOC] | ADR-007 Front Symfony UX | 1h | - |
| TASK-077 | [TEST] | Behat et vérification CSP de la navigation Turbo | 2,5h | TASK-074, TASK-075 |
| TASK-078 | [REV] | Revue DoD US-027 | 0,5h | TASK-076, TASK-077 |

**Total estimé** : 12h

## US-028 : Barre latérale conforme aux maquettes (Epic EPIC-005, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-079 | [FE-WEB] | Composant Coque:Menu avec icônes et entrées par rôle | 3h | TASK-078 |
| TASK-080 | [FE-WEB] | Repli responsive de la barre latérale | 1h | TASK-079 |
| TASK-081 | [TEST] | Behat et axe sur la barre latérale | 1,5h | TASK-080 |
| TASK-082 | [REV] | Revue DoD et fidélité US-028 | 0,5h | TASK-081 |

**Total estimé** : 6h

## US-029 : En-tête et menu utilisateur (Epic EPIC-005, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-083 | [FE-WEB] | Composant Coque:Entete (recherche, fraîcheur, thème segmenté, avatar) | 2,5h | TASK-078 |
| TASK-084 | [FE-WEB] | Menu utilisateur (Mon compte, Se déconnecter) | 2h | TASK-083, TASK-071 |
| TASK-085 | [TEST] | Behat et axe sur l'en-tête | 2h | TASK-084 |
| TASK-086 | [REV] | Revue DoD et fidélité US-029 | 0,5h | TASK-085 |

**Total estimé** : 7h

## US-030 : Composants de la charte (Epic EPIC-005, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-087 | [FE-WEB] | Composants Carte et TitrePage | 2h | TASK-078 |
| TASK-088 | [FE-WEB] | Composants CarteKpi et Badge | 3h | TASK-078 |
| TASK-089 | [FE-WEB] | Composants Tableau, ColonneTri et Bandeau | 3h | TASK-078 |
| TASK-090 | [TEST] | Tests de rendu et de contraste des composants | 2,5h | TASK-087, TASK-088, TASK-089 |
| TASK-091 | [REV] | Revue DoD US-030 | 0,5h | TASK-090 |

**Total estimé** : 11h

## US-031 : Liste des projets conforme à la maquette (Epic EPIC-005, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-092 | [DOC] | Écarts admis de la liste des projets | 0,5h | TASK-091 |
| TASK-093 | [BE] | ListerProjets enrichi des indicateurs | 4h | TASK-092 |
| TASK-094 | [BE] | Tri par dérive et filtre de recherche | 2,5h | TASK-093 |
| TASK-095 | [FE-WEB] | Gabarit de la liste conforme à la maquette | 4h | TASK-093 |
| TASK-096 | [TEST] | Behat liste des projets | 3h | TASK-094, TASK-095 |
| TASK-097 | [REV] | Revue DoD et fidélité US-031 | 1h | TASK-096 |

**Total estimé** : 15h

## US-032 : Fiche projet conforme à la maquette (Epic EPIC-005, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-098 | [DOC] | Écarts admis de la fiche projet | 0,5h | TASK-091, TASK-071 |
| TASK-099 | [FE-WEB] | En-tête de la fiche et méta | 2,5h | TASK-098 |
| TASK-100 | [FE-WEB] | Cartes KPI de la fiche | 4h | TASK-099 |
| TASK-101 | [FE-WEB] | Section Calcul de la marge et état masqué | 3h | TASK-100 |
| TASK-102 | [TEST] | Behat fiche projet | 3h | TASK-101 |
| TASK-103 | [REV] | Revue DoD et fidélité US-032 | 2h | TASK-102 |

**Total estimé** : 15h

## US-033 : Saisie du reste à faire en tableau unique (Epic EPIC-005, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-104 | [FE-WEB] | Live Component unique pour la saisie de tous les lots | 4h | TASK-103 |
| TASK-105 | [FE-WEB] | Contrôleur Stimulus raf-modifie et bandeau Enregistré | 2h | TASK-104 |
| TASK-106 | [FE-WEB] | Rafraîchir les KPI de la fiche après saisie | 2,5h | TASK-104 |
| TASK-107 | [TEST] | Behat saisie du RAF | 3h | TASK-105, TASK-106 |
| TASK-108 | [REV] | Revue DoD et fidélité US-033 | 0,5h | TASK-107 |

**Total estimé** : 12h

## US-034 : Historique du reste à faire par lot (Epic EPIC-005, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-109 | [FE-WEB] | Historique par lot en Turbo Frame | 3h | TASK-108 |
| TASK-110 | [TEST] | Behat historique par lot | 1,5h | TASK-109 |
| TASK-111 | [REV] | Revue DoD et fidélité US-034 | 0,5h | TASK-110 |

**Total estimé** : 5h

## US-035 : Accueils chef de projet et directeur conformes aux maquettes (Epic EPIC-005, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-112 | [BE] | Agrégats d'accueil (dérive et marge) | 3h | TASK-091 |
| TASK-113 | [FE-WEB] | Accueil du chef de projet | 3h | TASK-112 |
| TASK-114 | [FE-WEB] | Accueil du directeur | 2,5h | TASK-112 |
| TASK-115 | [TEST] | Behat accueils | 2h | TASK-113, TASK-114 |
| TASK-116 | [REV] | Revue DoD et fidélité US-035 | 0,5h | TASK-115 |

**Total estimé** : 11h

## US-036 : Connexion, accueil administrateur, imports et correspondances dans la charte (Epic EPIC-005, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-117 | [FE-WEB] | Connexion et accueil administrateur | 2,5h | TASK-091, TASK-071 |
| TASK-118 | [FE-WEB] | Imports (dépôt, suivi en turbo-frame) et correspondances | 4,5h | TASK-117 |
| TASK-119 | [TEST] | Behat écrans annexes | 3h | TASK-118 |
| TASK-120 | [REV] | Revue DoD et fidélité US-036 | 1h | TASK-119 |

**Total estimé** : 11h

## US-037 : Mon compte (Epic EPIC-005, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-121 | [BE] | Route et contrôleur Mon compte | 1,5h | TASK-086 |
| TASK-122 | [FE-WEB] | Gabarit Mon compte | 2,5h | TASK-121, TASK-071 |
| TASK-123 | [TEST] | Behat Mon compte | 1,5h | TASK-122 |
| TASK-124 | [REV] | Revue DoD, fidélité et démonstration du sprint | 0,5h | TASK-123 |

**Total estimé** : 6h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|

**Total estimé** : 0h

## Graphe de dépendances

```mermaid
graph TD
    TASK-068 --> TASK-069
    TASK-068 --> TASK-070
    TASK-069 --> TASK-071
    TASK-070 --> TASK-071
    TASK-073 --> TASK-074
    TASK-074 --> TASK-077
    TASK-075 --> TASK-077
    TASK-076 --> TASK-078
    TASK-077 --> TASK-078
    TASK-078 --> TASK-079
    TASK-079 --> TASK-080
    TASK-080 --> TASK-081
    TASK-081 --> TASK-082
    TASK-078 --> TASK-083
    TASK-083 --> TASK-084
    TASK-071 --> TASK-084
    TASK-084 --> TASK-085
    TASK-085 --> TASK-086
    TASK-078 --> TASK-087
    TASK-078 --> TASK-088
    TASK-078 --> TASK-089
    TASK-087 --> TASK-090
    TASK-088 --> TASK-090
    TASK-089 --> TASK-090
    TASK-090 --> TASK-091
    TASK-091 --> TASK-092
    TASK-092 --> TASK-093
    TASK-093 --> TASK-094
    TASK-093 --> TASK-095
    TASK-094 --> TASK-096
    TASK-095 --> TASK-096
    TASK-096 --> TASK-097
    TASK-091 --> TASK-098
    TASK-071 --> TASK-098
    TASK-098 --> TASK-099
    TASK-099 --> TASK-100
    TASK-100 --> TASK-101
    TASK-101 --> TASK-102
    TASK-102 --> TASK-103
    TASK-103 --> TASK-104
    TASK-104 --> TASK-105
    TASK-104 --> TASK-106
    TASK-105 --> TASK-107
    TASK-106 --> TASK-107
    TASK-107 --> TASK-108
    TASK-108 --> TASK-109
    TASK-109 --> TASK-110
    TASK-110 --> TASK-111
    TASK-091 --> TASK-112
    TASK-112 --> TASK-113
    TASK-112 --> TASK-114
    TASK-113 --> TASK-115
    TASK-114 --> TASK-115
    TASK-115 --> TASK-116
    TASK-091 --> TASK-117
    TASK-071 --> TASK-117
    TASK-117 --> TASK-118
    TASK-118 --> TASK-119
    TASK-119 --> TASK-120
    TASK-086 --> TASK-121
    TASK-121 --> TASK-122
    TASK-071 --> TASK-122
    TASK-122 --> TASK-123
    TASK-123 --> TASK-124
```

Chemin critique : US-027 → US-030 → US-032 → US-033 → US-034. US-026 (maquettes) en parallèle de US-027 ; sa validation par le PO conditionne US-029 (menu utilisateur), US-032 (marge masquée), US-036 et US-037.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 3 | 5,5h |
| [DB] | 0 | 0h |
| [BE] | 4 | 11h |
| [FE-WEB] | 23 | 64h |
| [TEST] | 11 | 25,5h |
| [DOC] | 4 | 3h |
| [REV] | 12 | 9h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
