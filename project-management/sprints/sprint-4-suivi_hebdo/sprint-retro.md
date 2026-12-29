# Sprint 4 — Rétrospective

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2026-12-29 |
| Format | Starfish |
| Facilitateur | orchestrateur (Claude) |
| Participants | 1 PO + 5 lanes d'agents |

> « Peu importe ce que nous découvrons, nous comprenons et croyons sincèrement que chacun a fait du mieux qu'il pouvait, compte tenu de ce qu'il savait à ce moment-là, de ses compétences et capacités, des ressources disponibles, et de la situation. » — Norman Kerth

## Faits du sprint

- 41 points livrés sur 41 engagés, en une journée (09:23 → 17:44), par 5 lanes en worktree dont 4 en parallèle.
- 5 fusions de lanes : 20 fichiers en conflit au total (`CHANGELOG.md`, `behat.dist.php`, `config/services.yaml`, `config/packages/doctrine.yaml`, `docs/openapi.json`, voter, fiche projet…).
- 2 incidents de fusion : deux migrations au même nom (`Version20261229120000`, lanes A et B) ; une accolade perdue dans `tests/Support/Projet/BaseProjets.php` à la résolution par union (lanes B et D), détectée par la vérification avant push.
- La suite avec couverture a dépassé le délai de 300 s de Composer à 1 115 tests.
- Maquettes du sprint validées par le PO en un aller-retour.

## Observations

**Continuer**
- Worktrees créés depuis la branche du sprint : aucun recalage côté worker (action 1 du sprint 3 tenue).
- `Tools/verifier-avant-push.sh` lancé après chaque fusion : il a arrêté deux régressions avant le push (action du sprint 2 enfin tenue).
- Maquettes manquantes produites et validées avant l'intégration des écrans.

**Commencer**
- Réserver un horodatage de migration par lane au lancement.
- Lancer `php -l` sur chaque fichier résolu à la main avant de commiter une fusion.

**Arrêter**
- Résoudre les conflits PHP par simple union de blocs : elle a perdu une accolade.

**Plus de**
- Aperçu local partagé par les lanes : le PO voit les écarts restants avant la PR.

**Moins de**
- Fichiers d'agrégation partagés (`services.yaml`, `behat.dist.php`, filtre de schéma Doctrine) : chaque nouvelle table ou contexte y crée un conflit.

## Thèmes identifiés

1. **Fusion des lanes** (●●●●) : conflits systématiques sur les fichiers d'agrégation, deux incidents.
2. **Durée de la suite** (●●) : 124 s sans couverture, plus de 300 s avec.
3. **Écrans au-delà du périmètre de la story** (●) : un texte « prochain sprint » resté dans l'accueil, un sous-titre resté en dur.

## Discussion

**Fusion des lanes.** Pourquoi des conflits à chaque fusion ? Parce que toutes les lanes ajoutent une ligne au même endroit de fichiers d'agrégation. Pourquoi ces fichiers ? Parce que l'enregistrement des dépôts, des contextes Behat et du filtre de schéma est centralisé. Cause racine : l'enregistrement explicite, là où l'autoconfiguration ou un fichier par module suffirait.

## Actions du sprint 5

| # | Action | Responsable | Échéance | Critère mesurable (DoD) | Priorité |
|---|--------|-------------|----------|-------------------------|----------|
| 1 | Découper les fichiers d'agrégation par module (contextes Behat chargés par motif, alias de dépôts par `#[AsAlias]`, filtre de schéma généré) | dev | Sprint 5 | ≤ 1 fichier en conflit par fusion de lane au sprint 5 (contre 4 en moyenne au sprint 4) | Haute |
| 2 | Attribuer à chaque lane une plage d'horodatage de migrations et un `php -l` obligatoire après résolution | orchestrateur | Sprint 5, au lancement des lanes | 0 migration en double, 0 erreur de syntaxe introduite par une fusion | Haute |
| 3 | Paralléliser ou alléger la suite (paratest, tests d'écran mutualisés) | dev | Sprint 5 | `composer quality` sous 5 min avec couverture, délai Composer ramené sous 600 s | Moyenne |

## Suivi des actions du sprint 3

| # | Action | Résultat |
|---|--------|----------|
| 1 | Worktrees depuis la branche du sprint | ✅ Fait (TASK-125, `Tools/creer-worktree-lane.sh`) ; 0 recalage |
| 2 | Aperçu HTTP pour les workers | ✅ Fait (TASK-126) ; 1 écart restant relevé par l'orchestrateur (objectif ≤ 1) |
| 3 | Étapes Behat préfixées par écran | ✅ Fait (TASK-127) ; 0 `Ambiguous step` à la fusion de 5 lanes |
| — | Sprint 2, action 1 : vérification avant push exécutable | ✅ Fait (TASK-128), lancée après chaque fusion |
| — | Sprint 2, action 2 : décision finance D5 sur le masquage | ❌ Toujours en attente de la finance |

## Check-out

ROTI : à donner par le PO.

## Dette à suivre

- Reportée : CSRF sur `DELETE /api/v1/session` ; Foundry en dépendances de production ; clés étrangères hors du mapping ORM (`doctrine:schema:validate` non synchrone) ; stockage `var/imports` partagé ; fichiers d'import sans purge ; décision D5.
- Nouvelle : jalons sans import (posés par le jeu fictif) ; carte « Facturation en retard » de l'accueil du directeur non alimentée ; ECharts complet (~1,1 Mo) faute d'outil de build ; décalage du jalon hors transaction du point hebdomadaire.
