# Tâches — Sprint 2 (fiche projet)

> Statuts suivis dans `.bmad/sprint-status.yaml` (`to-do | in-progress | done | blocked`), jamais ici.

## Synthèse

| US | Titre | Points | Tâches | Heures |
|----|-------|--------|--------|--------|
| US-004 | Correspondance des identifiants et traitement des anomalies | 5 | 7 | 15,5h |
| US-005 | Rejouer un import sans créer de doublon | 3 | 6 | 10,5h |
| US-021 | Thème clair par défaut et thème sombre conservé | 3 | 5 | 8,5h |
| US-006 | Vendu, consommé, reste à faire et atterrissage sur la fiche projet | 5 | 7 | 16,5h |
| US-007 | Saisir le reste à faire par lot ou par profil | 5 | 5 | 11,5h |
| US-008 | Marge vendue et marge à terminaison, avec masquage des coûts individuels | 8 | 7 | 17,5h |
| - | Tâches transverses | - | 3 | 3h |
| **Total** | | **29** | **40** | **83h** |

## US-004 : Correspondance des identifiants et traitement des anomalies (Epic EPIC-001, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-031 | [DB] | Entité Correspondance et migration | 2h | - |
| TASK-032 | [BE] | Résolution des identifiants dans ImporterLot | 3h | TASK-031 |
| TASK-033 | [BE] | Enregistrer une correspondance et résoudre les anomalies | 3h | TASK-032 |
| TASK-034 | [BE] | API correspondances et anomalies | 2h | TASK-033 |
| TASK-035 | [FE-WEB] | Écran Correspondances et anomalies d'un import | 3h | TASK-034 |
| TASK-036 | [TEST] | Tests Behat de US-004 | 2h | TASK-035 |
| TASK-037 | [REV] | Revue de US-004 | 0,5h | TASK-036 |

**Total estimé** : 15,5h

## US-005 : Rejouer un import sans créer de doublon (Epic EPIC-001, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-038 | [DB] | Empreinte du lot et statut « déjà appliqué » | 1h | TASK-032 |
| TASK-039 | [BE] | Rejeu sans doublon | 3h | TASK-038, TASK-033 |
| TASK-040 | [BE] | Import concurrent et échec en cours de paquet | 3h | TASK-039 |
| TASK-041 | [FE-WEB] | Bouton « Rejouer » sur le suivi d'import | 1h | TASK-039 |
| TASK-042 | [TEST] | Tests de rejeu sur PostgreSQL réel | 2h | TASK-040, TASK-041 |
| TASK-043 | [REV] | Revue de US-005 | 0,5h | TASK-042 |

**Total estimé** : 10,5h

## US-021 : Thème clair par défaut et thème sombre conservé (Epic EPIC-005, 3 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-044 | [DB] | Préférence utilisateur | 1h | - |
| TASK-045 | [BE] | API des préférences | 2h | TASK-044 |
| TASK-046 | [FE-WEB] | Thème sombre et sélecteur | 3h | TASK-045 |
| TASK-047 | [TEST] | Tests de US-021 et contrastes | 2h | TASK-046 |
| TASK-048 | [REV] | Revue de US-021 | 0,5h | TASK-047 |

**Total estimé** : 8,5h

## US-006 : Vendu, consommé, reste à faire et atterrissage sur la fiche projet (Epic EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-049 | [DB] | Reste à faire, budget révisé et faits quotidiens | 3h | - |
| TASK-050 | [BE] | Formules Atterrissage, Dérive et Avancement | 3h | - |
| TASK-051 | [BE] | Recalcul des faits et requête IndicateursProjet | 3h | TASK-049, TASK-050 |
| TASK-052 | [BE] | API des indicateurs | 2h | TASK-051 |
| TASK-053 | [FE-WEB] | Fiche projet : indicateurs et détail de formule | 3h | TASK-051 |
| TASK-054 | [TEST] | Tests de US-006 et parité | 2h | TASK-052, TASK-053 |
| TASK-055 | [REV] | Revue de US-006 | 0,5h | TASK-054 |

**Total estimé** : 16,5h

## US-007 : Saisir le reste à faire par lot ou par profil (Epic EPIC-002, 5 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-056 | [BE] | Saisir le reste à faire | 3h | TASK-051 |
| TASK-057 | [BE] | API du reste à faire | 2h | TASK-056 |
| TASK-058 | [FE-WEB] | Live Component de saisie du reste à faire | 4h | TASK-056 |
| TASK-059 | [TEST] | Tests de US-007 | 2h | TASK-057, TASK-058 |
| TASK-060 | [REV] | Revue de US-007 | 0,5h | TASK-059 |

**Total estimé** : 11,5h

## US-008 : Marge vendue et marge à terminaison, avec masquage des coûts individuels (Epic EPIC-002, 8 points)

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-061 | [DB] | Montants du projet et coût par profil | 3h | TASK-049 |
| TASK-062 | [BE] | Formules MargeVendue et MargeATerminaison | 2h | TASK-050 |
| TASK-063 | [BE] | Politique de masquage des coûts individuels | 4h | TASK-061, TASK-062 |
| TASK-064 | [BE] | Marges dans les indicateurs | 2h | TASK-063, TASK-051 |
| TASK-065 | [FE-WEB] | Marges sur la fiche projet | 3h | TASK-064, TASK-053 |
| TASK-066 | [TEST] | Tests de US-008 | 3h | TASK-065 |
| TASK-067 | [REV] | Revue de US-008 | 0,5h | TASK-066 |

**Total estimé** : 17,5h

## Tâches techniques transverses

| ID | Type | Tâche | Estimation | Dépend de |
|----|------|-------|------------|-----------|
| TASK-028 | [OPS] | Script de vérification avant push | 2h | - |
| TASK-029 | [DOC] | Consigne « rouge d'abord » pour les workers | 0,5h | - |
| TASK-030 | [DOC] | Mesure du temps réel par story | 0,5h | - |

**Total estimé** : 3h

## Graphe de dépendances

```mermaid
graph TD
    TASK-031 --> TASK-032
    TASK-032 --> TASK-033
    TASK-033 --> TASK-034
    TASK-034 --> TASK-035
    TASK-035 --> TASK-036
    TASK-036 --> TASK-037
    TASK-032 --> TASK-038
    TASK-038 --> TASK-039
    TASK-033 --> TASK-039
    TASK-039 --> TASK-040
    TASK-039 --> TASK-041
    TASK-040 --> TASK-042
    TASK-041 --> TASK-042
    TASK-042 --> TASK-043
    TASK-044 --> TASK-045
    TASK-045 --> TASK-046
    TASK-046 --> TASK-047
    TASK-047 --> TASK-048
    TASK-049 --> TASK-051
    TASK-050 --> TASK-051
    TASK-051 --> TASK-052
    TASK-051 --> TASK-053
    TASK-052 --> TASK-054
    TASK-053 --> TASK-054
    TASK-054 --> TASK-055
    TASK-051 --> TASK-056
    TASK-056 --> TASK-057
    TASK-056 --> TASK-058
    TASK-057 --> TASK-059
    TASK-058 --> TASK-059
    TASK-059 --> TASK-060
    TASK-049 --> TASK-061
    TASK-050 --> TASK-062
    TASK-061 --> TASK-063
    TASK-062 --> TASK-063
    TASK-063 --> TASK-064
    TASK-051 --> TASK-064
    TASK-064 --> TASK-065
    TASK-053 --> TASK-065
    TASK-065 --> TASK-066
    TASK-066 --> TASK-067
```

Chemin critique : TASK-049/050 → 051 → 061/062 → 063 → 064 → 065 → 066 → 067. En parallèle : US-004 → US-005 (même `ImporterLot`, même worker) et US-021.

## Répartition par couche

| Type | Tâches | Heures |
|------|--------|--------|
| [OPS] | 1 | 2h |
| [DB] | 5 | 10h |
| [BE] | 14 | 37h |
| [FE-WEB] | 6 | 17h |
| [TEST] | 6 | 13h |
| [DOC] | 2 | 1h |
| [REV] | 6 | 3h |

## Conventions

- ID `TASK-[NNN]`, taille 0,5 h à 8 h, un responsable par tâche, au plus 2 tâches en cours.
- Statuts dans `.bmad/sprint-status.yaml` : `to-do | in-progress | done | blocked`.
- Une tâche est terminée quand ses critères de validation et sa DoD sont cochés.
