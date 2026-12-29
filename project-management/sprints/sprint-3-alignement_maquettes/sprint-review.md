# Sprint 3 — Revue

Revue préparée le 2026-12-28, avant le merge de la PR #9 (brouillon) et avant la démonstration sur demo.

## Sprint Goal

> « Chaque écran livré reprend la coque, les composants et la mise en page des maquettes, dans les deux thèmes, et les écrans sans maquette en ont une dans la charte. »

**Atteint : ✅ (démonstration faite sur demo le 2026-12-28, après le merge de la PR #9).** Les 12 stories (56 points) sont mergées et archivées. Les écarts relevés à la démonstration sont mineurs et listés ci-dessous ; aucun ne bloque l'objectif.

## Démonstration

Faite le 2026-12-28 sur https://web-production-3a8342bf.up.railway.app (commit `f625b93`, données fictives du sprint 2, non rechargées), dans Chrome, avec les trois profils simulés.

- **Camille (CP)** : accueil (KPI dérive et marge, projet masqué exclu), liste (tri par dérive, marge masquée en libellé court), fiche (cartes KPI, calcul de la marge), saisie du reste à faire (le bouton « Enregistrer » ne s'active que si la valeur change ; rien n'a été enregistré), historique par lot en Turbo Frame, thème sombre, menu utilisateur, Mon compte, déconnexion.
- **Dominique (DP)** : accueil du portefeuille (12 projets), recherche « Bêta » depuis l'en-tête (2 projets). La marge masquée pour le CP est visible pour le DP, conformément à US-008 CA-4.
- **Administrateur** : accueil, imports (suivi des 7 lots), correspondances.
- **CSP** : écouteur `securitypolicyviolation` posé dans la page, puis navigation Turbo sur la fiche, Mon compte, la recherche, les imports et les correspondances : 0 violation, 0 attribut `style` dans le DOM.

Écarts relevés à la démonstration (à reprendre au sprint 4, aucun bloquant) :

1. Imports : le champ fichier est le contrôle natif du navigateur (« Choose File / No file chosen », en anglais) au lieu du bouton « Parcourir » de la maquette ; la colonne « Fichier » de la maquette est absente.
2. Correspondances : formulaire de saisie libre au lieu de la liste des identifiants inconnus avec « Rattacher » par ligne (écart déjà admis, voir plus bas) ; le libellé « Objet de l'application » est décalé par son texte d'aide.
3. En-tête : la mention de fraîcheur affiche « Données fictives » sans l'heure du dernier import ; l'administrateur voit une recherche de projets qui ne lui sert pas.
4. Liste des projets : la colonne « Marge finale » passe sur trois lignes (« vendue 28,00 % ») ; un chef de projet sans profil simulé s'affiche par son code (`sasha-cp`).
5. Accueil administrateur : « Anomalies à traiter » au lieu de « Identifiants à rattacher », sans badge de statut ni flèche sur les boutons.

| US | Parcours à montrer | Comparaison navigateur faite |
|----|--------------------|------------------------------|
| US-026 | Les 7 écrans complémentaires du canvas, en clair et en sombre (validés par le PO le 2026-12-28) | n/a |
| US-027 à US-030 | Coque : police, barre latérale par rôle, en-tête, recherche, thème, menu utilisateur, navigation Turbo | ✅ coque, menu utilisateur, thème sombre |
| US-031 | Liste des projets : tri par dérive, recherche, marge masquée en libellé court | ✅ |
| US-032 | Fiche projet : cartes KPI, calcul de la marge, état masqué sans euro, santé non calculée | ✅ |
| US-033, US-034 | Saisie du reste à faire en tableau unique, historique par lot | ❌ HTML et classes seulement |
| US-035 | Accueils CP (✅ comparé) et DP (❌ non comparé) | partielle |
| US-036 | Connexion (✅ comparée), accueil administrateur, imports, correspondances (❌) | partielle |
| US-037 | Mon compte | ❌ |

## Stories livrées

| ID | Titre | Points | Statut |
|----|-------|--------|--------|
| US-026 | Compléter les maquettes manquantes dans la charte | 3 | `review` |
| US-027 | Fondations du front : polices, CSS par composant, Turbo | 5 | `review` |
| US-028 | Barre latérale conforme aux maquettes | 3 | `review` |
| US-029 | En-tête et menu utilisateur | 3 | `review` |
| US-030 | Composants de la charte | 5 | `review` |
| US-031 | Liste des projets conforme à la maquette | 8 | `review` |
| US-032 | Fiche projet conforme à la maquette | 8 | `review` |
| US-033 | Saisie du reste à faire en tableau unique | 5 | `review` |
| US-034 | Historique du reste à faire par lot | 3 | `review` |
| US-035 | Accueils chef de projet et directeur conformes aux maquettes | 5 | `review` |
| US-036 | Connexion, accueil administrateur, imports et correspondances dans la charte | 5 | `review` |
| US-037 | Mon compte | 3 | `review` |

**Terminé en développement : 56/56 points, 12/12 stories**, en `review` (pas encore `done` : la démonstration sur demo reste à faire). Aucune story non terminée, aucun report.

## Métriques

| Métrique | Valeur | Remarque |
|----------|--------|----------|
| Points engagés / en revue | 56 / 56 | Capacité 30 : dépassement assumé par le PO |
| Vélocité de référence | 29 (sprint 2) | Le sprint 3 n'est pas une vélocité tant que les stories ne sont pas `done` |
| Tests (`composer quality`) | 733 tests PHPUnit, 92 scénarios Behat | Vert (vérifié par l'orchestrateur) |
| Couverture des lignes | 95,8 % | Seuil 80 % |
| Commits sur la branche | 46 (`git log main..HEAD`) | Dont les commits `test` précédant les `feat` |
| PR #9 | Brouillon, +7 820 / −1 154 lignes | |
| Bugs découverts / corrigés | 4 écarts visuels trouvés et corrigés | Pas de registre de bugs |

Burndown non produit : le travail s'est fait en un jour (2026-12-28) par lanes de workers parallèles, un burndown journalier n'aurait pas de sens.

## Comparaison avec les maquettes

Comparaison navigateur faite pour : coque, connexion, accueil CP, liste, fiche, menu utilisateur, thème sombre. Quatre écarts corrigés :

1. marge masquée affichée en libellé court avec le motif en note (liste) ;
2. flèche de tri espacée du libellé (`ColonneTri`) ;
3. santé non calculée en pastille neutre via `Badge` (fiche) ;
4. noms d'affichage au lieu des codes de compte (chef de projet, auteurs).

## Incidents

- **Fusion** : étape Behat ambiguë entre deux lanes, corrigée par `98cfa6f`.
- **Worktrees** : ceux des workers partaient de `main` et non de la branche du sprint ; chaque worker a dû faire un fast-forward. À corriger dans le processus (voir la rétro).

## Écarts admis avec les maquettes

Détail dans la section « Écarts admis avec la maquette » de chaque fiche. Principaux :

- **États vides explicites** (jamais de chiffre inventé) pour santé, jalon, facturé, staffing, alertes, historique à 8 semaines, graphiques (US-031, US-032, US-035).
- **Marge masquée (US-008)** : aucun chiffre ni euro ; libellé court « Masquée » dans la liste, motif en note.
- **Dérive sans couleur** dans la liste et la fiche, faute de seuils (US-009) et de santé (US-012).
- **Raccourcis dans le code** : indicateurs de la liste lus projet par projet (US-031, limite commentée `shortcut`) ; navigation clavier du sélecteur de lot sans flèches (US-034).
- **Accessibilité** : cibles du sélecteur de thème à 44 px au lieu de 36 px ; statut jamais porté par la seule couleur ; menu utilisateur en `<details>` natif sans `role="menu"`.
- **Écrans sans équivalent exact** : Correspondances garde sa saisie « Relier une clé » (US-036) ; accueil DP liste tous les projets (US-035) ; « Anomalies à traiter » remplace « Identifiants à rattacher ».
- **Hors périmètre** : saisie par profil, conflit de saisie concurrente et ajustement du directeur (US-033) ; gestion du mot de passe et de l'e-mail dans Mon compte (US-037).
- **Turbo et CSP** : la barre de progression de Turbo est remplacée par `turbo.css`, sans nonce (US-027, ADR-007).

## Non vérifié

- Comparaison côte à côte avec la maquette de Mon compte, de l'accueil DP et de la saisie du reste à faire : écrans vus sur demo, maquettes non rouvertes à côté (imports, correspondances et accueil administrateur l'ont été).
- axe-core : 0 violation sur les écrans de la lane A seulement.
- Enregistrement d'un reste à faire et dépôt d'un import sur demo : non faits, pour ne pas modifier les données de démonstration.
- Chiffres de tests et de couverture : rapportés par l'orchestrateur, non rejoués ici.

## Retours à collecter à la démo (non encore recueillis)

1. Les écrans reprennent-ils fidèlement les maquettes, en clair et en sombre ?
2. Les états vides (santé, jalon, facturé, graphiques) sont-ils acceptables jusqu'au sprint 4 ?
3. Les écarts admis (dérive sans couleur, marge masquée en libellé court, Correspondances) conviennent-ils ?
4. Priorité du sprint 4 : stories métier repoussées (US-009 à US-015, US-022).

Aucun retour de partie prenante à ce jour : rien n'est consigné comme reçu. Les maquettes complémentaires (US-026) sont la seule validation du PO, le 2026-12-28.

## Décisions et suite

- PR #9 mergée (`f625b93`), sprint clôturé (PR #10), démonstration faite et consignée ici (TASK-124).
- Reprendre les 5 écarts de la démonstration au sprint 4, avant les stories métier.
- Backlog : les stories métier (US-009 à US-015, US-022) passent au sprint 4 « suivi hebdo ».
- Suite : `/bear-workflow:retro` (dépassement de capacité, worktrees des workers).
