# Sprint 5 — Revue

## Informations

| Attribut | Valeur |
|----------|--------|
| Sprint | sprint-5-alertes_accueils « Alertes et accueils » |
| Période | 2026-12-29 → 2027-01-08 (code livré le 2026-12-30) |
| Engagé | 28 points, 5 stories (capacité 40) |
| Livré | 28 points, 5 stories en revue, 0 bloquée |
| PR | #17, brouillon, pas encore mergée |

## Objectif du sprint

> Chaque profil arrive sur un accueil qui montre ses alertes expliquées ou ses décisions à prendre, avec le rouge automatique, l'activité des 4 semaines et la facturation en retard ; les fichiers d'agrégation sont découpés par module et la suite de qualité tient sous 5 minutes.

**Statut : ✅ atteint.** Les 28 points sont livrés (PR #17, `8474093`) et la démonstration a eu lieu sur demo le 30/12/2026 (TASK-243), sur le jeu fictif rechargé.

## Stories livrées

| US | Titre | Points | Écarts admis (détail dans la fiche) |
|----|-------|--------|-------------------------------------|
| US-039 | Carte « Facturation en retard » de l'accueil du directeur | 2 | Carte « Finance » hors périmètre (US-020) ; pas de point d'API dédié |
| US-016 | Moteur d'alertes et rouge automatique | 8 | Pas de tri par santé ; seuils modifiables en base seulement (pas d'écran) ; seuils du CDC §10 non validés par la finance |
| US-017 | Accueil du chef de projet : alertes classées et expliquées | 8 | Pas de tableau d'évolution dans le détail d'une alerte ; boutons « Revoir le reste à faire » et « Demander un arbitrage » non repris ; temps manquants absents de « À faire cette semaine » |
| US-018 | Accueil du directeur : décisions à prendre | 5 | « Répondre à l'arbitrage » sur la même page ; « Cette semaine » et « 8 semaines » en « Non disponible » ; pas de relance d'analyse |
| US-019 | Activité des 4 semaines et alertes de staffing | 5 | Cartes TACE et « Besoins non couverts » hors périmètre ; lien « Analyser le staffing » absent (pas d'écran) ; graphique ECharts au lieu du SVG de la maquette |

Tâches transverses faites : TASK-193 à 199 (contextes Behat par motif, alias de dépôts par `#[AsAlias]`, `schema_filter` généré, plages de migrations par lane, suite parallèle sous 5 min), TASK-244 à 246 (pré-clôture : alignement sur les maquettes, correctifs techniques et sécurité, jeu fictif réaliste). TASK-200 (revue des 3 actions) : faite par la rétrospective.

## Pré-clôture demandée par le PO

Avant la clôture, le PO a demandé quatre chantiers : audits (UX/UI, technique, sécurité), mises à jour, optimisations et revue des écarts aux maquettes. Arbitrages du PO :

- **Maquettes** : tout corriger sauf la fiche projet (12 sections empilées au lieu de 5 blocs et d'écrans dédiés), reportée en **US-040 (sprint 6)**.
- **Audits** : correctifs techniques, accessibilité AA et sécurité basse ; mises à jour et CI.
- **Démo Railway publique** : barrière d'accès par mot de passe.
- **Contrastes** : charte gardée au niveau AA (le bouton principal à 4,5:1 et les textes secondaires à 6,4–6,8:1 ne passent pas AAA ; pas de modification des couleurs).

Réalisé :

- **Maquettes** : coque (entrées « Fiche projet » et « Point hebdomadaire »), connexion (bascule Clair/Sombre, ordre des profils), sous-titres datés, alertes et actions de la semaine du chef de projet, tendance sur 8 semaines, accueil du directeur à quatre cartes avec marge perdue, liste des alertes en deux tableaux, service d'accueil unique pour l'écran et l'API.
- **Sécurité** : connexion API en JSON same-origin, CSP `base-uri`/`form-action`, 404 pour une alerte ou un arbitrage hors périmètre, limiteurs de débit (connexion, dépôt d'import), ligne CSV bornée à 64 Kio, barrière d'accès HTTP basique de la démo (Argon2id, activée par variables Railway). Second audit (masquage US-008, injections) : aucune fuite ni injection.
- **Technique** : dérive de budget calculée à un seul endroit, échéancier sans écriture à la lecture, requête d'activité US-019 de **195 ms à 0,9 ms** (la JIT de PostgreSQL était déclenchée par des sous-requêtes corrélées).
- **Accessibilité** : zone du graphique nommée, repère d'absence du staffing à 3:1.
- **Mises à jour et CI** : PHPUnit 13.5.7, hadolint 2.19.0, Trivy 0.77.0 ; cache Composer et cache des couches Docker en CI ; image de production sans git, unzip ni composer ; service `database` inutilisé retiré du compose. FrankenPHP, PHP, Symfony, Node et npm étaient à jour, sans vulnérabilité.
- **Jeu fictif** : réaliste, avec 8 semaines d'historique et des dates relatives.

Non traité (audits) : contrastes AAA (décision du PO), `prefers-reduced-motion`, défilement horizontal de la liste à 375 px, mode worker FrankenPHP (à mesurer), CI séquentielle en un seul job, écarts de schéma Doctrine hors mapping (FK et index DBAL).

## Qualité

- Local, `Tools/verifier-avant-push.sh` : **1 432 tests PHPUnit, couverture 96,21 %** (95,97 % avant la pré-clôture), **175 scénarios Behat**, PHPStan max, Deptrac, PHP-CS-Fixer, styles en ligne, migrations : tout vert.
- Suite locale passée de **4 min 41 à environ 2 min** (paratest, Behat ×4).
- Un test de performance instable sous la suite parallèle a été corrigé (meilleure de 5 mesures).
- Chaque commit `feat` est précédé de son commit `test` rouge.
- CI de la PR #17 : voir la PR (brouillon).

## Revue navigateur (orchestrateur, aperçu local, données fictives)

Accueil du chef de projet, Mon compte et imports : conformes à la maquette. Écarts restants :

1. Noms de famille des profils (« Camille » au lieu de « Camille Roux »). **Non corrigé**.
2. Colonne « fichier » vide dans les imports du jeu fictif. **Non corrigé**.
3. Atterrissages affichés avec centièmes. **Non corrigé**.
4. En-tête de la connexion à recentrer avec la carte. **Corrigé** (`650046e`).
5. Un utilisateur connecté qui ouvre `/connexion` voit la page de connexion dans la coque. **Constaté, non corrigé**.

Non vérifié : rendu mobile à 375 px (fenêtre non redimensionnable, iframes interdites par `X-Frame-Options`) ; mode sombre comparé seulement sur l'accueil du directeur ; contrastes mesurés dans le navigateur.

## Démonstration sur demo

Faite le 30/12/2026 (TASK-243) sur https://web-production-3a8342bf.up.railway.app, après le merge de la PR #17 (déploiement Railway en SUCCESS, `/sante` 200) et le rechargement du jeu fictif (`doctrine:fixtures:load --purge-with-truncate`) : 3 projets rouges, 3 orange, 6 verts.

- **Connexion** : page sans menu ni en-tête ; une personne connectée qui ouvre `/connexion` revient sur son accueil.
- **Camille, cheffe de projet** : « 4 alertes sur vos 3 projets », alertes classées par gravité avec leur explication et leur action, « À faire cette semaine », cartes dérive, marge, facturé et temps saisis ; liste `/alertes` avec filtres ; menu utilisateur et déconnexion.
- **Dominique, directeur** : 4 cartes (décisions attendues, marge perdue 30,4 k€, intercontrat en S4, facturation en retard 48 450 €), « Décisions à prendre » (projets critiques non analysés, analysés, arbitrages ouverts, ligne « À surveiller »), réponse aux arbitrages, activité des 4 semaines avec intercontrat moyen 6,8 % et alerte de seuil sur la semaine 4.

Écarts constatés, à reprendre au sprint 6 :
- infobulle du graphique d'activité : libellés collés aux valeurs (« Ferme10 personnes ») et ligne « 0 personnes » en trop ; totaux en bout de barre coupés par le bord du graphique ;
- carte « Facturation en retard » : le badge déborde de la carte à 1 470 px ;
- « Décisions à prendre » : colonnes « Cette semaine » et « 8 semaines » vides (« — ») pour tous les projets.

## Reporté

- **US-040** : fiche projet alignée sur la maquette, sous-écrans dédiés (sprint 6).
- Liens « Staffing et ressources » et « Finance » du directeur (écrans inexistants), noms de famille des profils, fusion `Statut`/`StatutCalcule`.
- Seuils du CDC §10 toujours non validés par la finance.
