# Revue — Sprint 7 « Staffing et finance »

## Informations

| Attribut | Valeur |
|----------|--------|
| Date | 2027-01-01 (démonstration sur demo après le merge) |
| Période du sprint | 2027-01-04 → 2027-01-15 (prévue) ; travail des lanes réalisé les 31/12/2026 et 01/01/2027 |
| Animateur | orchestrateur (Claude) |
| PR | #25 (brouillon), branche `feature/sprint-7-staffing_finance` (122 commits depuis 8ba1cec) |
| Lanes | T, E, A, B, C, D, puis F, G, H, I, J, K |

## Objectif

> « Le directeur dispose des écrans « Staffing et ressources » (avec le besoin non couvert) et « Finance » dans le menu, les écarts de la démonstration du sprint 6 sont corrigés, les connecteurs Float et IA sont confrontés à la réalité de demo, les tuiles de la BU et la marge de la fiche projet sont complètes, et la dette d'architecture relevée au sprint 6 est résorbée. »

**Atteint : ⚠️ partiellement.** Tout est livré sauf la confrontation aux connecteurs réels : le jeton Float est toujours invalide, l'import reste simulé tant que `FLOAT_ACTIF` n'est pas posé, et l'essai réel (TASK-344) reste à faire sur demo. Les écrans, les tuiles, la marge et la dette d'architecture sont en revue.

## Stories livrées

| ID | Titre | Points | Démo | Statut |
|----|-------|--------|------|--------|
| US-050 | Port de lecture des collaborateurs et statut unique | 2 | ⏳ demo | ✅ en revue |
| US-042 | Corriger les écarts de la démonstration du sprint 6 | 2 | ⏳ demo | ✅ en revue |
| US-049 | Refactoriser les indicateurs de la BU selon l'OCP | 3 | ⏳ demo | ✅ en revue |
| US-044 | Sous-lignes des tuiles de la BU | 2 | ⏳ demo | ✅ en revue |
| US-045 | Montant de la marge à terminaison sur la fiche projet | 1 | ⏳ demo | ✅ en revue |
| US-046 | Écran « Staffing et ressources » du directeur | 6 | ⏳ demo | ✅ en revue |
| US-047 | Déclarer un besoin de staffing sur un projet | 3 | ⏳ demo | ✅ en revue |
| US-048 | Écran « Finance » du directeur | 4 | ⏳ demo | ✅ en revue |
| US-043 | Confronter Float et l'IA à la réalité de demo | 3 | — | 🔄 en cours (TASK-344 restante) |

**Livré (en revue) : 23/26 points (88 %)**, 8 stories sur 9. Le passage à « done » attend la validation du PO.

## User stories non terminées

| ID | Titre | Points | Avancement | Raison |
|----|-------|--------|------------|--------|
| US-043 | Confronter Float et l'IA à la réalité de demo | 3 | toutes les tâches faites sauf TASK-344 | l'essai réel des connecteurs se fait sur demo, après le merge ; le jeton Float reste invalide |

Action : TASK-344 se termine après le merge (commande `app:verifier-connecteurs` livrée). Restent aussi la démonstration (TASK-376). Ces deux tâches sont reportées telles quelles.

## Contenu livré

- **US-050** : un seul statut de santé (`Statut`, `StatutCalcule` supprimé, aucune migration) ; le module Projet lit les collaborateurs par les ports `FichesCollaborateurs` et `NomsCollaborateurs` (test d'architecture).
- **US-042** : alertes en jours entiers, lien « Point hebdomadaire » du menu vers le premier projet sans point, jeu fictif démontrable.
- **US-043** : commande `app:verifier-connecteurs` (sonde en lecture seule, sans secret), commutateur `FLOAT_ACTIF` (écran Imports : « Float simulé » ou « Float réel »), import simulé réduit à une anomalie volontaire.
- **US-049** : chaque indicateur de la BU est une classe (registre par balise de service) ; écrans, API et valeurs inchangés.
- **US-044 et US-045** : sous-lignes « Facturation du mois » et « Intercontrat » ; marge à terminaison en euros et en pourcentage (« 57 200 € · 27,9 % »).
- **US-046** : écran `/staffing` (charge contre capacité, personnes à traiter, besoins par profil), `GET /api/v1/bu/staffing`, droit `BU_VOIR_STAFFING`, seuils 80 % et 100 % en base.
- **US-047** : le chef de projet déclare un besoin (profil, 0,5 à 5 j par semaine, période, certitude), API `…/besoins`, table `besoin`.
- **US-048** : écran `/finance`, `GET /api/v1/bu/finance`, droit `BU_VOIR_FINANCE` ; blocs « Factures à émettre » et « N clients font X % de l'activité » (lane J, décision du PO du 01/01/2027) ; CA produit masqué à l'administrateur (lane K, même décision).
- **Transverses** : composant `Graphique` partagé (type `colonnes`, surface `carte`) ; outillage de la lane T (voir la rétrospective) ; tests indépendants de la date du jour (lane I, horloge figée) ; corrections des audits (lane H : accessibilité, plafonds des besoins, 415 hors `application/json`, lectures SQL sans LATERAL ni EXISTS corrélé).

## Métriques

| Métrique | Valeur | Tendance |
|----------|--------|----------|
| Points planifiés | 26 (capacité 40) | ↘️ vs 30 (S6) |
| Points livrés (en revue) | 23 | ↘️ vs 30 ; historique S2 à S6 : 29, 56, 41, 28, 30 |
| Taux de complétion | 88 % | ↘️ vs 100 % (S6) |
| Tâches planifiées | 69 | — |
| Commits depuis 8ba1cec | 122 | — |
| Audit de sécurité (partiel) | 0 haute, 1 moyenne, 3 basses, toutes corrigées (lanes H et K) | ↗️ (S6 : 8 hautes) |
| Audit technique (partiel) | 0 haute, 3 moyennes, 3 basses ; 2 lectures SQL corrigées | — |
| `composer audit`, `importmap:audit` | aucune alerte | = |

Vérification complète de la branche après la dernière fusion (793ce7d) : 2 069 tests PHPUnit (6 697 assertions), couverture 96,47 % des lignes, 266 scénarios Behat ; sprint 6 : 1 770 tests, 96,45 %, 223 scénarios. Le test de performance de la lecture Finance a mesuré 202 ms sous couverture : budget élargi de 50 % sous pcov, `shortcut` consigné. Le graphique de burndown n'est pas reproduit : les stories passent en revue en bloc par les fusions de lanes.

## Démonstration

Faite le 01/01/2027 sur demo (Railway, commit `c8451b8`, données fictives rechargées), connecteurs en mode simulé, derrière la barrière d'accès. Aucune erreur dans la console.

- **Dominique (directeur)** : accueil (décisions, marge perdue 30,4 k€, intercontrat de la semaine la plus exposée 10,0 %, facturation en retard 48 450 €) ; `/staffing` en colonnes verticales avec trait de capacité, « Personnes à traiter » en pastilles et « Les profils libres couvrent les besoins » sur deux colonnes ; `/finance` : tuiles, CA produit mensuel avec bande de cible 240 à 320 k€, échéancier facturé / à facturer, tableau par projet avec statuts ◆ ▲ ●, « Factures à émettre » (retards « ◆ 08/12 · 24 jours de retard ») et « 4 clients font 100 % de l'activité ».
- **Administrateur** : `/finance` avec CA produit, marge, reste à facturer et graphique de production « Masqué » ; tableau réduit à Contrat et Facturé, trié par contrat. `/imports` : « Float simulé · jeu fictif, aucun appel à Float ».
- **Camille (chef de projet)** : accueil avec les jours en entiers (« 100 j pour 90 j »), entrée « Staffing » du menu active sur le projet ; `/projets/{id}/staffing` : fil d'Ariane, bouton « Déclarer un besoin », besoin déclaré (développeur, 2 j par semaine du 11 au 29/01, probable, « Couvert ») puis supprimé après confirmation.
- **Connecteurs** : `app:verifier-connecteurs` répond « non configuré » pour Float et Anthropic : `FLOAT_API_TOKEN` et `ANTHROPIC_API_KEY` sont vides sur demo (décision du PO : simulation tant que le jeton Float n'existe pas ; clé Anthropic posée plus tard). TASK-344 reste ouverte.
- **Essai Anthropic (01/01/2027, après la pose de `ANTHROPIC_API_KEY`)** : la sonde répond « injoignable (400) ». Le diagnostic donne « credit balance is too low » : la clé est lue, mais le compte Anthropic n'a pas de crédit. Tant qu'il n'est pas approvisionné, la synthèse IA réelle échoue (la fiche garde la saisie manuelle). Écart relevé : la sonde classe ce refus de facturation en « injoignable » au lieu d'un état distinct.
- **Essai Anthropic réussi (01/01/2027, après l'ajout de crédit)** : `app:verifier-connecteurs` répond « joignable » en 1 356 ms. Float reste « non configuré » ; TASK-344 reste ouverte. L'état « refusé : facturation » est livré au sprint 8 (US-052).

Écarts relevés pendant la démonstration :

1. Les chiffres de la BU de janvier sont « Non disponible » : le jeu fictif n'a aucun temps au 1er du mois (démonstration un 1er janvier).
2. `/staffing` : « À traiter » dit « Aucun profil Développeur libre » pour la Refonte du portail alors que le tableau des profils annonce « +15,50 j libres » sur S1 à S4 (fenêtres différentes, à clarifier).
3. Liste des projets : le reste, l'atterrissage et la dérive gardent deux décimales (« 37,99 j », « 99,99 j ») ; l'accueil est en jours entiers.
4. « Poids des clients » : la barre du premier client occupe toute la largeur (échelle relative au premier, pas à 100 %).
5. Texte du masquage Finance : « les coûts sont réservés au directeur » s'affiche aussi sous le CA produit, qui n'est pas un coût.
6. Sans projet consulté, l'entrée « Staffing » du chef de projet ouvre la liste des projets.

## Écarts admis (consignés dans les fiches)

- **US-046** : pas de série « Affaires en vente, pondérées », ni de filtre « Site », ni de bouton « Simuler un scénario » ; « Actions attendues » nommé « À traiter » ; TACE non filtré par profil.
- **US-047** : pas de bouton « Annuler » ; graphique du projet en barres horizontales ; profils limités à ceux des collaborateurs connus.
- **US-048** : pas d'entrée « Mois sous la cible » dans la légende ; mois futurs de l'échéancier non montrés ; statuts de la marge en constantes (6 et 2 points, à passer en base quand la finance valide, D5) ; cible du CA produit jugée sans filtre seulement.
- **Hors sprint (décision du PO)** : site, pipeline « affaires en vente », simulation de scénario, export CSV.

## Points de vigilance

- **Aucun appel réel** à Float ni à Anthropic : le jeton Float est invalide, tout reste simulé. Le contrat de l'API Float n'est pas confirmé.
- Les lanes F et G (alignement sur les maquettes, composant `Graphique`) ont été nécessaires parce que les écrans avaient été livrés sans comparaison visuelle.
- **Constats non traités** : UX 10 (axe Finance sur 12 mois), 12 (import Float sans confirmation), 13 (en-tête mobile à 375 px) ; bouton « Remplir le point hebdomadaire » qui paraît désactivé pour le directeur ; technique 4 et 5 ; trois lectures SQL qui comparent les seuils à `now()` du serveur ; l'administrateur ne voit jamais « Aucune donnée à afficher » sur Finance ; jeu fictif à 4 clients (« 4 clients font 100 % »).
- **Optimisations proposées** : PHPUnit parallèle ou runner plus gros en CI (PHPUnit = 56 % des 5 min 40 de CI), image de production Alpine à tester, axe-core en CI. PostgreSQL 18/19 est une décision à part.

## Feedback des parties prenantes

À recueillir auprès du PO (démonstration faite le 01/01/2027).

### Positif
- {à remplir}

### À améliorer
- {à remplir}

### Nouvelles idées
- {à remplir}

### Questions à poser au PO
1. Les constats non traités (UX 10, 12, 13 ; bouton du point hebdomadaire) entrent-ils au sprint 8 ?
2. Quand le bon jeton Float sera-t-il posé pour terminer TASK-344 ?
3. Les statuts de la marge (6 et 2 points) conviennent-ils, en attendant la décision D5 ?
4. Faut-il corriger les trois lectures SQL sur `now()` du serveur au sprint 8 ?

## Impact sur le backlog

| Action | US | Description |
|--------|-----|-------------|
| Terminer | US-043 | TASK-344 : essai réel des connecteurs sur demo |
| À créer (proposition) | — | Constats UX 10, 12, 13 et bouton « Remplir le point hebdomadaire » |
| À créer (proposition) | — | Seuils lus à `now()` du serveur (trois lectures SQL), constats techniques 4 et 5 |
| À créer (proposition) | — | CI plus rapide (PHPUnit parallèle), axe-core en CI |

À confirmer par le PO à la revue.

## Prochaines étapes

1. Merge de la PR #25 après validation du PO.
2. Démonstration sur demo (TASK-376) et essai réel des connecteurs (TASK-344) dès que le jeton Float est valide.
3. `/bear-workflow:retro 7 --close` après la rétrospective ; revue des actions (TASK-314).
