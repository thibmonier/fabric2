# Sprint 7 — Staffing et finance

## Objectif du sprint

> Le directeur dispose des écrans « Staffing et ressources » (avec le besoin non couvert) et « Finance » dans le menu, les écarts de la démonstration du sprint 6 sont corrigés, les connecteurs Float et IA sont confrontés à la réalité de demo, les tuiles de la BU et la marge de la fiche projet sont complètes, et la dette d'architecture relevée au sprint 6 est résorbée.

## Informations

| Champ | Valeur |
|-------|--------|
| Numéro | 7 |
| Dates | 2027-01-04 → 2027-01-15 (10 jours ouvrés) |
| Capacité | 40 points (vélocité des sprints 3 à 6 : 56, 41, 28, 30) |
| Engagement | 26 points, 9 stories, 69 tâches, ~183 h |
| Statut | suivi dans `.bmad/sprint-status.yaml` |

## Stories sélectionnées (ordre d'exécution)

| Ordre | ID | Titre | Points | Implements |
|-------|----|-------|--------|------------|
| 1 | US-050 | Port de lecture des collaborateurs et statut unique | 2 | FR-018, FR-057 |
| 2 | US-042 | Corriger les écarts de la démonstration du sprint 6 | 2 | FR-004 |
| 3 | US-043 | Confronter Float et l'IA à la réalité de demo | 3 | FR-032, FR-030 |
| 4 | US-049 | Refactoriser les indicateurs de la BU selon l'OCP | 3 | FR-018 |
| 5 | US-044 | Sous-lignes des tuiles de la BU | 2 | FR-018 |
| 6 | US-045 | Montant de la marge à terminaison sur la fiche projet | 1 | FR-013, FR-007 |
| 7 | US-046 | Écran « Staffing et ressources » du directeur | 6 | FR-017, FR-057 |
| 8 | US-047 | Déclarer un besoin de staffing sur un projet | 3 | FR-043, FR-006 |
| 9 | US-048 | Écran « Finance » du directeur | 4 | FR-018, FR-030 |

US-050 (fusion de `Statut` et `StatutCalcule`, 38 fichiers) passe seule le jour 1, avant les autres lanes.

## Tâches transverses (actions de la rétrospective du sprint 6)

| Tâches | Action |
|--------|--------|
| TASK-308 | CHANGELOG en fragments (`changelog.d/`), assemblés en fin de sprint |
| TASK-309 | Vérification complète après chaque fusion de lane |
| TASK-310 | Comparaison écran / maquette dans chaque lane (Playwright) |
| TASK-311, 313 | Pré-clôture à mi-sprint puis avant la PR : audits UX/UI, technique, sécurité, mises à jour, écarts aux maquettes |
| TASK-312 | Vérification mobile des écrans livrés |
| TASK-314 | Revue des actions de la rétro du sprint 6 |
| TASK-376 | Démonstration sur demo après le merge |

## Décisions du PO (planification du 31/12/2026)

- Périmètre : écarts de la démo du sprint 6 et vraies clés, tuiles BU et marge, écrans Staffing et Finance, dette technique.
- **Float** : le jeton posé sur demo n'est pas encore le bon. On garde la simulation tant que le bon jeton n'est pas obtenu : le client réel n'est utilisé qu'avec `FLOAT_ACTIF=1` en plus du jeton (TASK-341, livrée en premier dans sa lane).
- Lien « Point hebdomadaire » du menu : premier projet du chef de projet sans point cette semaine, sinon la liste de ses points.
- « Besoin » : déclaré par le chef de projet (FR-043, sorti du « hors prototype » du PRD), pas déduit du reste à faire.
- Hors sprint, consignés en écarts admis : site, pipeline (« affaires en vente »), simulation de scénario, export CSV.
- Seuils du staffing : 80 % (sous-chargé) et 100 % (surcharge), repris de la maquette, stockés en base.
- Droits : écrans Staffing et Finance réservés au directeur et à l'administrateur, marges masquées comme les coûts.
- Maquettes à produire et à faire valider avant intégration : Staffing et Finance en sombre et mobile (TASK-345, TASK-367), formulaire de besoin (TASK-358).

## Lanes

| Lane | Contenu |
|------|---------|
| T | Transverses TASK-308 à 310, fusionnées avant les autres |
| E | US-050, fusionnée la première (jour 1) |
| A | US-042, puis US-043 (commutateur Float en premier) |
| B | US-049, puis US-044, puis US-045 |
| C | US-046, puis US-047 |
| D | US-048 (après l'ADR-012 et la lane B ; entrée de menu après la lane C) |

Fichiers partagés à risque : menu latéral (`Menu.php`, fusions A, C, D dans cet ordre), jeu fictif (`JeuFictifFixtures`), `docs/openapi.json` (régénéré à chaque fusion), `config/services.yaml`, `deptrac.yaml`.

## Risques

| Risque | Probabilité | Impact | Mitigation |
|--------|-------------|--------|------------|
| Validation tardive des maquettes Staffing et Finance | Moyenne | Fort | Produites le jour 1, validées avant la mi-sprint |
| Fusion `Statut` / `StatutCalcule` (38 fichiers) | Moyenne | Moyen | Lane E seule, fusionnée le jour 1 |
| Lane C lourde (~63 h) | Moyenne | Moyen | US-047 confiée à un second worker si la lane B finit tôt |
| Contrat de l'API Float non vérifié | Forte | Moyen | Confrontation à la documentation (TASK-339) ; import réel désactivé (`FLOAT_ACTIF`) |
| Lectures sur 12 mois sans index | Moyenne | Moyen | Index et `EXPLAIN` sur 100 000 lignes, < 200 ms |
| Formules et seuils non validés par la finance (D5 en attente) | Forte | Moyen | Formules isolées, seuils en base |
