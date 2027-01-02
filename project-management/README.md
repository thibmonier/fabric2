# Gestion de projet — Pilotage de La Fabrique (prototype, lot 0)

Track Enterprise. Documents : [PRD](./prd.md) · [personas](./personas.md) · [spec technique](./tech-spec.md) ·
[architecture](./architecture/) · [ADR](../docs/adr/) · [Definition of Done](./definition-of-done.md) ·
[dépendances](./dependencies-matrix.md). Statut des stories : `.bmad/sprint-status.yaml` (source unique).

## Vue d'ensemble

Prototype qui doit répondre aux questions PT-01 à PT-08 du cahier des charges sur un jeu de données fictif
(12 projets, 25 personnes, 6 mois). Périmètre du backlog : FR P0 et P1 du PRD ; les FR P2 (lot 1) viendront après la
décision de lancer.

## Personas

| ID | Persona | Rôle |
|----|---------|------|
| P-001 | Camille, cheffe de projet | principal |
| P-002 | Dominique, directeur de La Fabrique | principal |
| P-003 | Sacha, contrôleur financier | secondaire |
| P-004 | Morgan, administrateur de l'outil | secondaire |

## Epics

| ID | Epic | Stories | Points | Sprints |
|----|------|---------|--------|---------|
| [EPIC-001](./backlog/epics/EPIC-001-socle-import.md) | Socle et import (walking skeleton) | US-001 à 005 | 26 | 1 |
| [EPIC-002](./backlog/epics/EPIC-002-fiche-projet.md) | Fiche projet | US-006 à 010 | 28 | 2 |
| [EPIC-003](./backlog/epics/EPIC-003-point-hebdo-notes.md) | Point hebdomadaire et notes | US-011 à 015 | 23 | 3 |
| [EPIC-004](./backlog/epics/EPIC-004-accueils-alertes.md) | Accueils et alertes | US-016 à 020 | 34 | 4, 5 |
| [EPIC-005](./backlog/epics/EPIC-005-design-system.md) | Design system | US-021, 022 | 8 | 1, 3 |
| [EPIC-006](./backlog/epics/EPIC-006-ia-fraicheur-float.md) | IA, fraîcheur et Float (non bloquant) | US-023 à 025 | 12 | 5 |

**MMF** : EPIC-001 + US-006, US-007, US-016, US-017 (import → atterrissage → alerte → accueil).

## Roadmap (capacité supposée : 30 points par sprint de 2 semaines)

| Sprint | Objectif | Points |
|--------|----------|--------|
| [1 Walking skeleton](./sprints/sprint-1-walking_skeleton/sprint-goal.md) | Import CSV fictif → liste de mes projets avec droits, écran et API, sur demo | 29 |
| [2 Fiche projet](./sprints/sprint-2-fiche_projet/sprint-goal.md) | Atterrissage, marges, échéancier, staffing, saisie du RAF | 28 |
| [3 Alignement sur les maquettes](./sprints/sprint-3-alignement_maquettes/sprint-goal.md) | Coque, composants et écrans fidèles aux maquettes, Mon compte | 56 |
| [4 Suivi hebdo](./sprints/sprint-4-suivi_hebdo/sprint-goal.md) | Point hebdo prérempli, notes, arbitrages, graphiques | 28 |
| [5 Alertes et accueils](./sprints/sprint-5-alertes_accueils/sprint-goal.md) | Rouge automatique, accueils CP et DP, facturation en retard | 28 |
| [6 BU et P1](./sprints/sprint-6-bu_et_p1/sprint-goal.md) | Fiche projet, chiffres BU, Float lecture seule, synthèse IA, fraîcheur | 30 |
| [7 Staffing et finance](./sprints/sprint-7-staffing_finance/sprint-goal.md) | Écrans Staffing et Finance, écarts de la démo du sprint 6, Float et IA sur demo, tuiles BU, dette technique | 26 |
| [8 Alertes et dashboards](./sprints/sprint-8-alertes_dashboards/sprint-goal.md) | Reliquats du sprint 7, accuser ou reporter une alerte, contrôle des alertes, dashboard Projets et filtres, risques, staffing et reste à faire, détail des temps | 37 |
| [9 Sources et fiche projet](./sprints/sprint-9-sources_fiche_projet/sprint-goal.md) | Marge perdue unique, onglets de la fiche projet, 404 hors périmètre, staffing par profil, import CSV Float, dernière valeur connue, écarts entre sources, préparation du point CP / DP par l'IA | 35 |

**Total** : 37 stories, 187 points, 6 sprints. Sprint 3 ajouté le 2026-12-28 pour aligner les écrans sur les maquettes
(décision du PO) ; les sprints suivants sont décalés d'un rang.

## Workflow

1. `/bear-project:backlog add epic` - Créer un EPIC
2. `/bear-project:backlog add story` - Ajouter des User Stories
3. `/bear-project:backlog move story US-XXX sprint-N` - Planifier le sprint
4. `/bear-project:backlog add task` ou `/bear-workflow:start` - Créer les tâches
5. `/bear-workflow:status --board` - Suivre l'avancement
6. `/bear-project:backlog move task` - Mettre à jour les statuts

### Lanes de workers parallèles

- Créer le worktree d'une lane **depuis la branche du sprint** : `Tools/creer-worktree-lane.sh <lane> feature/<sprint> [chemin]`. Le script refuse la lane (et supprime le worktree) si son HEAD ne descend pas de `origin/feature/<sprint>` : aucun fast-forward manuel côté worker.
- Base de la lane : `Tools/creer-worktree-lane.sh` la consigne dans `var/lanes.log` ; `Tools/fusionner-lane.sh` refuse une lane dont la base enregistrée manque ou n'est pas dans son historique et dans celui du sprint (message : recréer la lane), sauf `--outrepasser-base=<motif>` (journalisé).
- Lane d'écran : si elle modifie `templates/`, `assets/styles/` ou `src/**/Presentation/Web`, `Tools/fusionner-lane.sh` exige `var/mobile/comparaison/<lane>/rapport.md` (`Tools/verifier-mobile.sh --maquette --lane=<lane> --ecran=…` depuis la tête de la lane, clair et sombre, aucun écran « Non comparé »), sauf `--sans-rapport=<motif>` (note du PO dans la fiche, journalisé).
- Audits de pré-clôture : chaque agent d'audit (sécurité, technique) écrit un rapport partiel selon `Tools/modele-rapport-audit.md` avant le premier tiers de son budget de tours, puis le complète ; un audit arrêté sans rapport est relancé sur le périmètre de la section « Non vérifié ».
- Aperçu HTTP d'une lane : `Tools/lancer-apercu.sh <projet-compose> <port>` (HTTP local, sans certificat) ; arrêt : `Tools/lancer-apercu.sh --arreter <projet-compose>`.
- Plage de migrations par lane : chaque lane reçoit un préfixe de version (sprint 5 : lane T `Version2026123001xxxx`, B `…02xxxx`, C `…03xxxx`, D `…04xxxx`) ; la migration générée par Doctrine est renommée (fichier et classe) dans la plage de sa lane. `composer migrations-ctrl` échoue sur une version en double ou illisible ; `VERIFIER_PLAGE_MIGRATIONS=2026123001 Tools/verifier-avant-push.sh` échoue aussi sur une migration nouvelle hors plage.
- Après toute fusion ou résolution de conflit : `Tools/verifier-syntaxe-php.sh` (`php -l` sur les fichiers PHP changés depuis `origin/main`, ou sur les fichiers passés en argument) ; `Tools/verifier-avant-push.sh` le lance.
- Ajouter une story ne doit plus toucher de fichier commun : contextes Behat découverts par motif (`tests/Behat/*Context.php`), port du Domain aliasé par `#[AsAlias(Port::class)]` sur son adaptateur d'Infrastructure, table DBAL déclarée par le dépôt (`#[AutoconfigureTag('app.table_dbal', ['table' => 'nom'])]`).
- Avant de pousser : `Tools/verifier-avant-push.sh` (assets, base de test, migrations, `php -l`, `composer quality`, YAML de statut).

## Statuts

| Icône | Statut | Description |
|-------|--------|-------------|
| 🔴 | To Do | Pas encore commencé |
| 🟡 | In Progress | En cours |
| ⏸️ | Blocked | Bloqué |
| 🟢 | Done | Terminé |

## Agents disponibles

### 🎯 Product Owner (`@po`)
Expert en gestion de backlog, personas, User Stories et priorisation.
- Certifié CSPO (Certified Scrum Product Owner)
- Maîtrise : INVEST, 3C, Gherkin, SMART, MoSCoW, MMF

### 🔧 Tech Lead (`@tech`)
Expert en architecture, décomposition technique et facilitation Scrum.
- Certifié CSM (Certified Scrum Master)
- Maîtrise : Architecture hexagonale

## Commandes personnalisées

### Génération & Gestion de Backlog (`/bear-project:`)

| Commande | Description |
|----------|-------------|
| `/bear-workflow:plan --only=backlog` | Génère le backlog complet |
| `/bear-workflow:start N` | Décompose le sprint N en tâches |
| `/bear-project:migrate --analyze` | Analyser le backlog existant |
| `/bear-project:migrate` | Migrer un backlog existant |
| `/bear-project:migrate --resync` | Synchroniser l'index du backlog |

### Gestion des EPICs (`/bear-project:`)

| Commande | Description |
|----------|-------------|
| `/bear-project:backlog add epic "Nom"` | Créer un nouvel EPIC |
| `/bear-project:backlog list epic` | Lister tous les EPICs |
| `/bear-project:backlog edit epic EPIC-XXX` | Modifier un EPIC |

### Gestion des User Stories (`/bear-project:`)

| Commande | Description |
|----------|-------------|
| `/bear-project:backlog add story EPIC-XXX "Nom"` | Créer une User Story |
| `/bear-project:backlog list story` | Lister les User Stories |
| `/bear-project:backlog edit story US-XXX` | Modifier une US |
| `/bear-project:migrate --stories` | Mettre à jour plusieurs US |

### Gestion des Tasks (`/bear-project:`)

| Commande | Description |
|----------|-------------|
| `/bear-project:backlog add task US-XXX "[TYPE] Desc" Xh` | Créer une tâche |
| `/bear-project:backlog list task` | Lister les tâches |
| `/bear-project:backlog move task TASK-XXX statut` | Changer le statut |

### Visualisation & Exécution (`/bear-project:`)

| Commande | Description |
|----------|-------------|
| `/bear-workflow:status --board` | Afficher le Kanban du sprint |
| `/bear-workflow:status --queue` | Statut par lot des éléments |
| `/bear-workflow:implement N` | Exécuter un sprint complet |
| `/bear-workflow:implement --epic EPIC-XXX` | Exécuter un EPIC complet |
| `/bear-workflow:implement --queue` | Exécuter la file d'attente |
| `/bear-workflow:plan --only=prd` | Générer le PRD |
| `/bear-workflow:design` | Générer la spécification technique |

### Sprint

| Commande | Description |
|----------|-------------|
| `/bear-workflow:status` | Métriques détaillées du sprint |
| `/bear-project:backlog move story US-XXX statut` | Changer statut/sprint d'une US |
| `/bear-project:backlog next story` | Prochaine story prête pour le dev |
| `/bear-project:backlog move story --auto` | Routage automatique des stories |
| `/bear-workflow:implement US-XXX` | Développer une story |

### Quality Gates (`/bear-gate:`)

| Commande | Description |
|----------|-------------|
| `/bear-gate:check backlog` | Valide la conformité du backlog (score /100) |
| `/bear-gate:check prd` | Valider le PRD |
| `/bear-gate:check spec` | Valider la spécification technique |
| `/bear-gate:check story US-XXX` | Valider une User Story (DoD) |
| `/bear-gate:check sprint N` | Valider un sprint |
| `/bear-gate:check all` | Rapport de qualité complet |

## Structure projet

```
project-management/
├── README.md                     # Vue d'ensemble
├── personas.md                   # Définition des personas (min 3)
├── definition-of-done.md         # DoD du projet
├── dependencies-matrix.md        # Matrice des dépendances (Mermaid)
├── backlog/
│   ├── epics/
│   │   └── EPIC-XXX-nom.md       # Avec MMF
│   └── user-stories/
│       └── US-XXX-nom.md         # INVEST + 3C + Gherkin SMART
└── sprints/
    └── sprint-{N}-{slug}/
        ├── sprint-goal.md        # Sprint Goal + Cérémonies + Rétro
        ├── sprint-dependencies.md
        ├── board.md              # Kanban
        └── tasks/
            ├── README.md
            └── TASK-XXX.md       # Un fichier par tâche
```

## Standards SCRUM appliqués

### Fondamentaux
- **3 Piliers** : Transparence, Inspection, Adaptation
- **Manifeste Agile** : 4 valeurs, 12 principes
- **Sprint** : 2 semaines fixe
- **Vélocité** : 20-40 points/sprint

### User Stories
- Format : "En tant que [P-XXX]... Je veux... Afin de..."
- Validation **INVEST** : Independent, Negotiable, Valuable, Estimable, Sized ≤8pts, Testable
- Les **3 C** : Carte, Conversation, Confirmation
- **Vertical Slicing** : UI + API + DB

### Critères d'Acceptance
- Format **Gherkin** : GIVEN [contexte] / WHEN [acteur] [action] / THEN [résultat]
- Validation **SMART** : Spécifique, Mesurable, Atteignable, Réaliste, Temporel
- Minimum : 1 nominal + 2 alternatifs + 2 erreurs

### Epics
- **MMF** (Minimum Marketable Feature) obligatoire
- Dépendances avec graphe **Mermaid**

### Sprints
- Sprint 1 = **Walking Skeleton** (fonctionnalité complète minimale)
- **Sprint Goal** en une phrase
- **Cérémonies** : Planning (Part 1 & 2), Daily, Review, Rétro, Affinage
- **Directive Fondamentale** de la Rétrospective incluse

### Tâches
- Estimation en **heures** (0.5h - 8h max)
- Types : [DB], [BE], [FE-WEB], [FE-MOB], [TEST], [DOC], [REV], [OPS]
- Dépendances avec graphe **Mermaid**
- Statuts : 🔲 À faire | 🔄 En cours | 👀 Review | ✅ Done | 🚫 Bloqué

## Workflow recommandé

```bash
# 1. Initialiser le backlog
/bear-workflow:plan --only=backlog

# 2. Valider la conformité
/bear-gate:check backlog

# 3. Planifier le sprint 1
/bear-workflow:start 001

# 4. Obtenir la prochaine story
/bear-project:backlog next story

# 5. Développer une story
/bear-workflow:implement US-XXX

# 6. Suivre le sprint
/bear-workflow:status

# 7. Préparer le sprint suivant
/bear-workflow:start 002
```

## Conventions de nommage

| Élément | Format | Exemple |
|---------|--------|---------|
| Epic | EPIC-XXX-nom | EPIC-001-authentification |
| User Story | US-XXX-nom | US-001-inscription |
| Persona | P-XXX | P-001 |
| Sprint | sprint-{N}-{slug} | sprint-1-walking_skeleton   |
| Tâche | TASK-XXX | TASK-005 |
