# Personas — Pilotage de La Fabrique

> 2026-12-28 · Personas fictifs construits à partir du CDC (§2, §3, §5, §12) ; noms inventés.
> P-001 est le persona principal. P-001 et P-002 sont les deux profils simulés du prototype (FR-019).

---

## P-001 — Camille, cheffe de projet (principal)

> « Je passe ma fin de semaine à recopier des chiffres d'Everwin dans un tableau que personne ne lit en entier. »

**Contexte** : 9 ans d'expérience, ancienne développeuse, pilote 3 projets (deux forfaits, un centre de services
agile) depuis Nantes. Travaille sur un poste fixe, remplit parfois ses notes sur mobile entre deux réunions client.

**Objectifs**
1. Savoir chaque semaine si chacun de ses projets dérive, en jours et en marge.
2. Facturer chaque échéance à temps, sans relance de la finance.
3. Passer moins de 10 minutes par projet sur le point hebdomadaire.

**Frustrations**
- Double saisie : les mêmes chiffres sont recopiés depuis Everwin et Float dans un fichier de reporting.
- Le consommé d'Everwin est difficile à rapprocher du reste à faire réel.
- Les arbitrages demandés au directeur se perdent dans les e-mails, sans échéance.
- Les noms de projets diffèrent entre Everwin, Float et GitLab.

**Motivations** : être reconnue pour un pilotage fiable ; anticiper plutôt que justifier une dérive.

**Comportements** : ouvre ses outils le lundi matin ; préfère les écrans denses aux tableaux de bord décoratifs ;
se méfie d'un outil perçu comme une surveillance individuelle.

**Scénarios d'usage**

| Contexte | Besoin | Action | Résultat |
| --- | --- | --- | --- |
| Lundi matin, nouvelle semaine | Faire le point de ses 3 projets | Ouvre le point hebdomadaire prérempli (FR-007), cote les axes (FR-008), indique sa confiance (FR-009) | Point rempli en moins de 10 minutes |
| Le lot 2 d'un forfait a pris du retard | Recalculer l'atterrissage | Saisit le reste à faire du lot (FR-003) | Atterrissage et dérive recalculés, historisés |
| Le budget ne suffit plus | Obtenir une décision | Demande un arbitrage avec cause, options et échéance (FR-011) | Le directeur est notifié, la demande reste ouverte |

**Critères de décision** : moins de saisie qu'aujourd'hui ; chiffres identiques à Everwin ; aucune donnée individuelle exposée.

---

## P-002 — Dominique, directeur de La Fabrique et directeur de projet

> « Je n'ai pas besoin de douze reportings, j'ai besoin des trois décisions à prendre cette semaine. »

**Contexte** : dirige l'entité (≈ 30 personnes, Nantes et Rennes), porte aujourd'hui le rôle de DP sur tous les
projets ; responsable de la marge, du staffing et de la relation avec la direction de Conserto.

**Objectifs**
1. Repérer en moins d'une minute les projets à traiter (PT-05).
2. Prendre les décisions avec chiffres, cause, options et échéance sous les yeux.
3. Anticiper l'intercontrat et les trous de staffing à 4 semaines.

**Frustrations**
- Les reportings homogènes masquent les projets réellement en difficulté.
- La consolidation des chiffres de la BU est manuelle et tardive.
- Trop d'alertes tue l'alerte : il ignore les listes longues.
- Un chef de projet peut présenter un projet « vert » alors qu'un seuil critique est franchi.

**Motivations** : piloter par exception ; défendre la marge de l'entité devant la direction.

**Comportements** : consulte l'accueil entre deux réunions ; descend dans le détail seulement quand un chiffre l'impose ;
veut voir la règle derrière chaque alerte.

**Scénarios d'usage**

| Contexte | Besoin | Action | Résultat |
| --- | --- | --- | --- |
| Lundi, préparation des points CP | Savoir quels projets traiter | Ouvre l'accueil (FR-012), lit les décisions par projet critique (FR-015) | 3 projets identifiés en moins d'une minute |
| Un projet dépasse son budget sans analyse du CP | Ne pas le manquer | L'accueil le montre en rouge, « Aucune analyse du chef de projet » (FR-016) | Intervention auprès du CP |
| Fin de mois | Anticiper la charge | Lit l'activité à 4 semaines et les chiffres BU (FR-017, FR-018) | Intercontrat repéré avant qu'il n'arrive |

**Critères de décision** : liste courte et justifiée ; chiffres identiques partout ; détail accessible en un clic.

---

## P-003 — Sacha, contrôleur financier (secondaire)

> « Je veux une seule formule de marge, la même partout, et que je puisse la vérifier. »

**Contexte** : rattaché à la finance de Conserto ; suit la facturation et le budget de La Fabrique. N'utilise pas le
prototype ; valide les formules du CDC §10 (H-09) et saisira le coût journalier par profil au lot 3.

**Objectifs**
1. Faire valider une définition unique de chaque indicateur.
2. Rapprocher chaque mois l'application et Everwin sans écart inexpliqué.
3. Préparer la facturation du mois à partir de l'échéancier.

**Frustrations**
- Chaque reporting calcule la marge à sa façon.
- Les échéances non facturées remontent trop tard.
- Les coûts individuels circulent dans des fichiers non protégés.

**Motivations** : fiabilité des chiffres ; traçabilité des corrections.

**Comportements** : travaille sur exports et tableurs ; vérifie le détail d'un calcul avant d'y croire.

**Scénarios d'usage**

| Contexte | Besoin | Action | Résultat |
| --- | --- | --- | --- |
| Avant le lancement du lot 1 | Valider les formules | Relit les formules affichées dans le détail des marges (FR-004) | Formules validées ou corrigées dans le CDC |
| Clôture mensuelle (lot 3) | Rapprocher avec Everwin | Compare consommé et facturé | Écarts listés |
| Facturation (lot 3) | Savoir quoi facturer | Consulte l'échéancier (FR-005) | Factures à émettre identifiées |

**Critères de décision** : formules uniques et explicables ; droits stricts sur les coûts.

---

## P-004 — Morgan, administrateur de l'outil (secondaire)

> « Mon travail, c'est que les imports passent et que chaque ligne soit reliée à la bonne personne. »

**Contexte** : profil technique, gère les comptes, les connecteurs et la table de correspondance. Ne voit ni les
données financières ni les données RH (CDC §3). Dans le prototype, ce rôle est tenu par le développeur.

**Objectifs**
1. Importer les fichiers sans doublon (FR-021, FR-022).
2. Relier chaque identifiant entre outils et traiter les anomalies (FR-020).
3. Garantir qu'aucun connecteur n'écrit dans une source (FR-032).

**Frustrations**
- Un import en échec découvert plusieurs jours plus tard.
- Des identifiants différents pour la même personne selon l'outil.
- Des jetons d'accès aux droits trop larges.

**Motivations** : fiabilité et sécurité des flux.

**Comportements** : rejoue un import plutôt que de corriger à la main ; documente chaque correspondance.

**Scénarios d'usage**

| Contexte | Besoin | Action | Résultat |
| --- | --- | --- | --- |
| Nouvel export Everwin | Charger les temps | Importe le CSV (FR-022) | Données chargées, anomalies listées |
| Import erroné | Corriger | Rejoue l'import corrigé (FR-021) | Résultat identique, sans doublon |
| Personne inconnue dans Float | Relier | Complète la correspondance (FR-020) | Ligne reliée |

**Critères de décision** : contrôles identiques pour CSV et API ; anomalies explicites ; lecture seule garantie.

---

## Matrice personas × fonctionnalités

★★★ critique · ★★ important · ★ utile · — non concerné

| Fonctionnalité | P-001 CP | P-002 Directeur | P-003 Finance | P-004 Admin |
| --- | --- | --- | --- | --- |
| FR-001 Liste de mes projets | ★★★ | ★★ | — | — |
| FR-002 Vendu, consommé, RAF, atterrissage | ★★★ | ★★★ | ★★ | — |
| FR-003 Saisie du RAF | ★★★ | ★ | — | — |
| FR-004 Marges | ★★ | ★★★ | ★★★ | — |
| FR-005 Échéancier | ★★★ | ★★ | ★★★ | — |
| FR-006 Staffing 8 semaines | ★★ | ★★ | — | — |
| FR-007 à FR-009 Point hebdomadaire | ★★★ | ★★ | — | — |
| FR-010 Notes CP / DP | ★★ | ★★ | — | — |
| FR-011 Arbitrage | ★★ | ★★★ | — | — |
| FR-012 à FR-014 Accueil et alertes | ★★★ | ★★★ | — | — |
| FR-015, FR-016 Décisions, rouge automatique | ★ | ★★★ | — | — |
| FR-017, FR-018 Activité 4 semaines, chiffres BU | — | ★★★ | ★ | — |
| FR-019 Profils et droits | ★★ | ★★ | ★★ | ★★★ |
| FR-020 à FR-022 Imports et correspondance | ★ | ★ | ★ | ★★★ |
| FR-023, FR-024 Thèmes et graphiques | ★★ | ★★ | ★ | ★ |
| FR-030 Synthèse IA | ★★ | ★ | — | — |
| FR-032 Connecteur Float lecture seule | — | ★ | — | ★★★ |

## Anti-personas

- **Le contrôleur de performance individuelle** : veut classer les développeurs d'après GitLab ou les temps saisis.
  Interdit (CDC §8, PRJ-18) : aucune mesure par personne.
- **Le planificateur quotidien** : veut affecter des personnes heure par heure. Float reste l'outil maître (CDC §2).
- **Le comptable émetteur** : veut émettre les factures depuis l'application. L'application prépare et contrôle, l'outil de gestion émet.
- **L'utilisateur de données réelles pendant le prototype** : veut tester avec les vrais chiffres. Interdit (SEC-08).
