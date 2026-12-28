# Sprint 1 — Rétrospective (Starfish)

> Directive : chacun a fait de son mieux avec ce qu'il savait au moment des faits.

Rétrospective faite le 2026-12-28, sprint **non clos** (stories en `review`, merge en attente de GO humain ; pas de `--close`).

| Continuer | Commencer | Arrêter | Plus de | Moins de |
|-----------|-----------|---------|---------|----------|
| Spike PHP 8.6 en premier (risque levé tôt) | Vérifier `.env.test` (ou équivalent) dans la vérification pré-push | Laisser un worker sauter le rouge d'abord (US-003) | Vérification locale dans les conditions de la CI | Dépendance à des actions humaines tardives (TASK-005 découverte bloquée en fin de sprint) |
| Dépendances strictes entre stories (US-001 → US-002 → US-003) | Mesurer le temps réel par story (PT-08) | Estimer en heures pour des agents IA (non comparable au temps réel) | Parité écran/API testée dès la story, comme en US-003 | Surprises d'outillage (locale, `.gitignore`, facturation CI) |
| Orchestrateur seul à écrire les statuts | Déployer demo dès le début du sprint suivant | Laisser CodeRabbit (compte GitHub) commenter les PR sans l'avoir voulu | | |

## Faits du sprint

- Planification : 29 pts prévus (~120 h) ramenés à 18 pts (~55 h), 27 tâches.
- Exécution : trois workers IA séquentiels (US-001 + socle, US-002, US-003) le 28/12 ; 3 stories en `review`, CA 15/15 ; 215 tests PHPUnit, couverture 95,5 %, 24 scénarios Behat, MSI 97 %, CI verte.
- Incidents : CI bloquée par la facturation GitHub (dépôt rendu public) ; `.gitignore` excluait `.env.test` → `KERNEL_CLASS` manquant en CI, vu seulement après push ; estimateur de coût bear cassé sous locale française (contourné par `LC_ALL=C`) ; démo impossible (TASK-005 laissée à l'humain).

## Dette à suivre

- CSRF sur `DELETE /api/v1/session`.
- Foundry en dépendances de production.
- Clés étrangères inter-modules hors du mapping ORM.
- Stockage `var/imports` partagé web/worker pour la production.
- Tri de l'API par nom seulement (écart avec l'écran).

## Actions du sprint 2

| # | Action | Responsable | Échéance | Critère mesurable | Priorité |
|---|--------|-------------|----------|-------------------|----------|
| 1 | Déployer demo sur Railway (TASK-005), puis faire la démo (TASK-027) ; régler le stockage `var/imports` partagé web/worker | dev | Début du sprint 2 (avant toute nouvelle story) | URL demo répond 200, import CSV fictif et `/projets` de Camille démontrés sur demo, démo consignée dans `sprint-review.md` | Haute |
| 2 | Imposer et vérifier le rouge d'abord pour les workers : consigne de worker + preuve exigée (sortie du test en échec avant le code) | dev | Avant le lancement du premier worker du sprint 2 | 100 % des stories du sprint 2 montrent un commit ou une trace de test rouge avant le correctif ; vérifié en revue de chaque story | Haute |
| 3 | Ajouter la vérification de `.env.test` (ou équivalent : `KERNEL_CLASS` déclaré, fichiers requis non ignorés) à la vérification pré-push | dev | Avant le premier push du sprint 2 | Le script pré-push échoue si le fichier ou la variable manque (testé en le retirant) ; 0 échec CI dû à un fichier ignoré au sprint 2 | Haute |
| 4 | Mesurer le temps réel par story et par tâche (horodatage début/fin) pour PT-08 | dev | Sprint 2 (dès la première story) | Colonne « Passé » renseignée pour 100 % des stories du sprint 2 | Moyenne |
| 5 | Retirer CodeRabbit des PR du dépôt (désactiver l'app au niveau du compte pour ce dépôt, supprimer toute configuration du dépôt) | dev | Avant l'ouverture de la première PR du sprint 2 | 0 commentaire CodeRabbit sur les PR du sprint 2 | Basse |

## Temps passé par story (pour PT-08)

Le temps réel par story n'a **pas été mesuré** : exécution par agents IA en une journée (28/12). La colonne « Passé » reste vide, rien n'est estimé a posteriori. L'estimation en heures n'est pas comparable au temps réel des agents (voir action 4).

| US | Estimé | Passé |
|----|--------|-------|
| US-001 | 12,5 h | non mesuré |
| US-002 | 22 h | non mesuré |
| US-003 | 10 h | non mesuré |
| Transverses | 12 h | non mesuré |

## Suivi des actions précédentes

Premier sprint : aucune action précédente.
