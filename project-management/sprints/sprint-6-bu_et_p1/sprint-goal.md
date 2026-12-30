# Sprint 6 — BU et P1

## Objectif du sprint

> Le directeur suit les chiffres de la BU avec leurs cibles, la fiche projet suit la maquette avec ses sous-écrans, les écarts de la démonstration du sprint 5 sont corrigés, et les fonctions non bloquantes (fraîcheur par source, Float en lecture seule, synthèse IA) sont démontrées sur des adaptateurs simulés.

## Informations

| Champ | Valeur |
|-------|--------|
| Numéro | 6 |
| Dates | 2026-12-30 → 2027-01-08 (7 jours ouvrés, 1er janvier férié) |
| Capacité | 40 points (vélocité des sprints 2 à 5 : 29, 56, 41, 28) |
| Engagement | 30 points, 6 stories, 61 tâches, ~154 h |
| Statut | suivi dans `.bmad/sprint-status.yaml` |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-041 | Corriger les écarts de la démonstration du sprint 5 | 2 | FR-015 |
| 2 | US-040 | Fiche projet alignée sur la maquette, sous-écrans dédiés | 8 | — |
| 3 | US-020 | Chiffres de pilotage de la BU | 8 | FR-018 |
| 4 | US-023 | Fraîcheur des données par source | 2 | FR-031 |
| 5 | US-024 | Connecteur Float en lecture seule | 5 | FR-032 |
| 6 | US-025 | Proposition de synthèse IA du point hebdomadaire | 5 | FR-030 |

US-041 reprend les trois écarts constatés à la démonstration du sprint 5 ; US-040 la refonte de la fiche reportée par la pré-clôture du sprint 5.

## Tâches transverses (actions de la rétrospective du sprint 5)

| Tâches | Action |
|--------|--------|
| TASK-247 | Nouvelles dépendances installées seules avant les lanes (`anthropic-ai/sdk`, `symfony/scheduler`), compatibilité PHP 8.6 et `composer audit` |
| TASK-248 | Outil de vérification mobile : Playwright dans l'image Docker `mcr.microsoft.com/playwright`, captures 375 px et 1 470 px, clair et sombre |
| TASK-249, 250 | Pré-clôture à mi-sprint puis avant la PR : audits UX/UI, technique, sécurité, mises à jour, écarts aux maquettes |
| TASK-251 | Vérification mobile des écrans livrés |
| TASK-252 | Revue des actions de rétrospective |
| TASK-307 | Démonstration sur demo après le merge |

## Maquettes à produire et à faire valider avant intégration

- US-020 : tuiles de la BU (TACE, congés, TJM, CA produit et leurs cibles) et détail d'un chiffre.
- US-023 : mention de fraîcheur par source.
- US-024 : écran Imports avec la source Float et l'échec de jeton.
- US-025 : bloc Synthèse du point hebdomadaire (bureau et mobile).

## Décisions du PO (planification du 30/12)

- **Cibles du CA produit** : celles de la maquette `dashboard-finance` (240 à 320 k€), stockées dans la table `seuil` historisée, modifiables sans redéploiement ; la fiche US-020 (150 à 200 k€) est alignée.
- **Mois** : tuiles sur le mois en cours « à date », tendance sur 6 mois ; la page Finance complète reste hors sprint.
- **Fraîcheur** : une source est « ancienne » au-delà de 2 jours (seuil en base).
- **Float** : import quotidien à 06:00 (Europe/Paris) par `symfony/scheduler`, lancement manuel par commande et par bouton administrateur ; adaptateur simulé en dev, test et demo, réel seulement si la clé existe (posée par le PO).
- **Synthèse IA** : API Anthropic, modèle `claude-opus-5-6` (variable `IA_MODELE`), réelle seulement si `IA_ACTIVE=1` et la clé présente ; `POST /api/v1/projets/{projetId}/points-hebdo/synthese` ; données minimisées (niveaux et tendances, texte pseudonymisé, ni projet ni client ni coût) ; le chef de projet relit et modifie la proposition avant publication.
- **Fiche projet** : « Facturé » masqué comme la marge ; sous-écrans en navigation Turbo.
- **US-041** : « Cette semaine » = variation de l'atterrissage depuis le dimanche précédent ; « 8 semaines » = la courbe de la liste des projets.

## Lanes

| Lane | Contenu | Migrations |
|------|---------|------------|
| T | TASK-247 seule d'abord, puis outil mobile, pré-clôtures, revue, démo | — |
| A | US-041 puis US-040 | aucune |
| B | US-020 (son écran attend la fusion de US-041) | `2026123102xxxx` |
| C | US-024 puis US-023 (écran de fraîcheur en dernier) | `2026123103xxxx` |
| D | US-025 | `2026123104xxxx` |

## Risques

| Risque | Mitigation |
|--------|------------|
| 154 h pour 7 jours ouvrés | lanes en parallèle ; si le sprint déborde, retirer l'écran de fraîcheur, puis le bouton « Lancer l'import Float » |
| SDK Anthropic ou Scheduler incompatibles avec PHP 8.6.1 | tranché par TASK-247 ; repli sur `symfony/http-client` |
| Scheduler sans worker sur demo | `messenger:consume scheduler_default async` ; sinon commande et bouton |
| Formules de la finance non validées | isolées et modifiables (ADR-003) |
| Aucun appel réel à Float ni à Anthropic testé | le PO pose les clés et fait l'essai |
| Blocs de la fiche déplacés : `data-*` et scénarios cassés | adaptés à chaque tâche, aucun scénario supprimé sans équivalent |
