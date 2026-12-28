# Plan — `/bear-workflow:plan --only=backlog` (prototype, lot 0)

## Context

Phase Planification (2/4), track Enterprise ; PRD (porte 100 %) et tech-spec (porte 100 %) existent. Le backlog
transforme les FR P0 et P1 en user stories verticales (Twig/Live Component + API Platform + Doctrine/PostgreSQL),
avec `**Implements**` vers les FR et `Spec Technique` vers les sections de `tech-spec.md`.
Décisions utilisateur : capacité **30 points / sprint de 2 semaines** ; dépendances **déclarées honnêtement**
(la porte INVEST affichera 5/6 sur [I] pour les stories dépendantes : avertissement attendu, signalé) ;
périmètre **P0 + P1** (les FR P2 restent dans le PRD, CDC §15).

Existant : `README.md` et `backlog/index.md` sont des squelettes bear-craft → mis à jour en conservant leur partie
« commandes » ; `personas.md` (4 personas, matrice, anti-personas) conservé, complété seulement si un élément exigé
manque (citation, motivations, comportements) ; `.bmad/sprint-status.yaml` squelette → ajout des stories, rien d'écrasé.

## Découpage (25 stories, 131 points, 5 sprints)

| Sprint | Stories (points) | FR |
|--------|------------------|----|
| 1 Walking skeleton (29) | US-001 connexion profil simulé + coque d'accueil (5) ; US-002 import CSV format commun projets/temps (8) ; US-003 liste de mes projets avec consommé, droits écran+API (5) ; US-004 correspondance et anomalies (5) ; US-005 rejeu sans doublon (3) ; US-021 thèmes clair/sombre (3) | FR-019, 022, 001, 020, 021, 023 |
| 2 Fiche projet (28) | US-006 vendu/consommé/RAF/atterrissage (5) ; US-007 saisie RAF historisée (5) ; US-008 marges + masquage (8) ; US-009 échéancier + alerte facturation (5) ; US-010 staffing 8 semaines (5) | FR-002 à 006 |
| 3 Suivi (28) | US-011 point hebdo prérempli (5) ; US-012 cotations + justification (5) ; US-013 confiance jalon + dérive date (3) ; US-014 fil de notes (5) ; US-015 arbitrage (5) ; US-022 graphiques ECharts + tableau (5) | FR-007 à 011, 024 |
| 4 Alertes et accueils (26) | US-016 moteur d'alertes + rouge automatique (8) ; US-017 accueil CP : alertes classées et expliquées (8) ; US-018 accueil DP : décisions à prendre (5) ; US-019 activité 4 semaines (5) | FR-012 à 017 |
| 5 BU et P1 (20) | US-020 chiffres BU (8) ; US-023 fraîcheur (2) ; US-024 Float lecture seule (5) ; US-025 synthèse IA (5) | FR-018, 030, 031, 032 |

Epics : EPIC-001 Socle et import (US-001..005), EPIC-002 Fiche projet (US-006..010), EPIC-003 Point hebdo et notes
(US-011..015), EPIC-004 Accueils et alertes (US-016..020), EPIC-005 Design system (US-021, 022), EPIC-006 IA et Float
(US-023..025). MMF : EPIC-001 + US-006, US-007, US-016, US-017 (chaîne import → atterrissage → alerte → accueil).

## Fichiers

1. `project-management/backlog/epics/EPIC-00{1..6}-*.md` — valeur, tableau des stories, dépendances, MMF, taille.
2. `project-management/backlog/user-stories/US-0{01..25}-*.md` — template `user-story.md` : métadonnées, traçabilité
   (`Implements`, `Dépend de`, `Spec Technique`), carte « En tant que P-00x… afin de… », Conversation (questions
   ouvertes), ≥ 5 CA Gherkin (1 nominal, 2 alternatifs, 2 erreurs), critères par couche (UI, API, persistance),
   notes techniques (composants, endpoints, tables de la tech-spec), MoSCoW. Pas de statut dans le markdown.
3. `project-management/definition-of-done.md` — code, tests (80 %, formules et droits 100 %), couches, parité
   écran/API, accessibilité, docs, qualité (PHPStan max, API < 200 ms), déploiement demo, validation PO.
4. `project-management/dependencies-matrix.md` — graphe Mermaid epics et stories, chemin critique.
5. `project-management/sprints/sprint-{1..5}-{slug}/sprint-goal.md` + `sprint-dependencies.md` (sprint 1 détaillé,
   rétro Starfish ; sprints 2–5 prévisionnels).
6. `.bmad/sprint-status.yaml` — 25 entrées `status: backlog`, `sprint_id: null`, `story_points`, `epic_id`,
   `priority`, `dependencies`, `tasks: {total: 0}`, `acceptance_criteria.total`, `history` (none → backlog, horodatage
   `date -u`). `metadata` inchangé (le sprint démarre avec `/bear-workflow:start 1`).
7. `project-management/README.md`, `backlog/index.md` — vue d'ensemble, epics, roadmap ; `workflow-status.yaml` —
   `backlog: done`, `next_command: /bear-workflow:start 1`.

## Vérification

- Lancer `/bear-gate:check backlog` et rapporter le résultat réel (avertissements [I] attendus).
- Script : chaque FR P0/P1 couvert par ≥ 1 story ; aucune story > 8 points ni sans `Implements` ; 5 CA par story ;
  nombre de stories identique entre markdown et `sprint-status.yaml`.
- YAML (`sprint-status.yaml`, `workflow-status.yaml`) validé avec Ruby.
