# US-063: Confronter le staffing et le reste à faire profil par profil

## Métadonnées
- **ID**: US-063
- **EPIC**: EPIC-002
- **Sprint**: sprint-9-sources_fiche_projet
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 8
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2027-01-02
- **Mis à jour**: 2027-01-02

## Traçabilité
- **Implements**: FR-042, FR-003
- **Dépend de**: US-061, US-006, US-010
- **Bloque**: -
- **Maquette de référence**: `staffing-projet-confrontation*.html` (clair, sombre, mobile), `saisie-reste-a-faire*.html` ; saisie par lot et profil à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** chef de projet,
**je veux** saisir mon reste à faire par lot et par profil et le confronter au staffing prévu profil par profil, avec un graphique, un tableau et un encadré « Comment lire »,
**afin** de savoir quel profil manque, de combien de jours, et quelle date de fin en résulte pour chacun.

## Écarts admis avec la maquette

- Le PO a décidé (02/01/2027) de livrer la maquette telle quelle : graphique par profil, tableau « Confrontation par profil », encadré « Comment lire la date de fin ». Aucun écart voulu ; l'écart non listé du sprint 8 (quatre tuiles globales) est supprimé.
- Réponse par défaut à faire valider : le reste à faire se saisit par lot ET par profil (la table `reste_a_faire` a déjà `profil_code`) ; la dernière saisie de chaque couple (lot, profil) fait foi ; une saisie par profil sur un lot remplace la saisie sans profil de ce lot ; une saisie ancienne sans profil reste une ligne « Non ventilé », jamais répartie d'office. Alternative écartée : répartition au prorata des affectations, qui invente des chiffres.
- Profil lu sur `collaborateur.profil_code` pour les affectations ; un profil sans reste à faire saisi affiche « Reste à faire non saisi », jamais zéro.

## Critères d'Acceptation

### CA-1 (nominal) : Saisie par lot et par profil
```gherkin
GIVEN le lot « Recette » du projet
WHEN le chef de projet saisit 24 j pour « QA » et 16 j pour « UX / UI » avec un commentaire
THEN deux lignes d'historique sont ajoutées avec auteur et date, et le reste à faire du lot vaut 40 j
```

### CA-2 (nominal) : Confrontation par profil
```gherkin
GIVEN un projet dont Dév. back a 62 j à faire, 40 j fermes et 10 j provisoires
WHEN le chef de projet ouvre l'onglet Staffing
THEN la ligne Dév. back dit « −12 j » et « Non couvert : manque 12 j sur l'horizon », et le tableau porte une ligne par profil puis une ligne Projet
```

### CA-3 (nominal) : Date de fin résultante par profil
```gherkin
GIVEN un profil dont le cumul d'affectations atteint le reste à faire la semaine 8
WHEN la confrontation s'affiche
THEN la ligne indique « S8 · 26/02 cumul atteint » et le graphique montre la barre du profil sans la marquer « non couvert »
```

### CA-4 (alternatif) : Reste à faire non ventilé
```gherkin
GIVEN un lot dont la seule saisie n'a pas de profil
WHEN la confrontation s'affiche
THEN une ligne « Non ventilé » porte ce reste à faire, aucun profil n'en reçoit une part, et un lien renvoie à la saisie par profil
```

### CA-5 (alternatif) : Profil sans reste à faire
```gherkin
GIVEN un profil affecté mais sans reste à faire saisi
WHEN la confrontation s'affiche
THEN sa ligne dit « Reste à faire non saisi » avec un lien vers la saisie, jamais zéro, et le total Projet ne l'inclut pas
```

### CA-6 (nominal) : Le graphique et le tableau disent la même chose
```gherkin
GIVEN le même projet
WHEN je lis l'écran et `GET /api/v1/projets/{id}/staffing`
THEN le graphique, le tableau et l'API portent les mêmes jours par profil et le même total, lisibles sans JavaScript
```

### CA-7 (erreur) : Profil inconnu ou jours négatifs
```gherkin
GIVEN le formulaire de saisie
WHEN le profil est hors référentiel ou les jours sont négatifs
THEN la saisie est refusée avec un message sur le champ, par l'écran comme par l'API (422)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Saisie par lot et profil (Live Component existant étendu), carte de confrontation : graphique par profil, tableau, encadré « Comment lire », états vides, clair, sombre, 375 px |
| API (API Platform) | `GET /api/v1/projets/{id}/staffing` expose `profils[]` (resteAFaire, ferme, provisoire, ecart, dateFinResultante) et le total ; `POST` de saisie accepte `profil`, mêmes handlers et voter, RFC 9457 |
| Base de données | Index `(lot_id, profil_code, saisi_le DESC)` sur `reste_a_faire`, migration réversible ; aucune colonne nouvelle |
| Statistiques / Projet | Formules `EcartStaffing` et `FinResultante` (US-061) appliquées par profil ; règle de ventilation consignée dans l'ADR-014 |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Retro du sprint 8, cause racine : la porte vérifie les écrans livrés, pas la couverture de tous les écrans de la maquette. La fiche porte donc dès le premier jour le tableau « maquette → livré / écart admis » (action 2). Réutilise `ConfronterStaffingHandler` (26 semaines), `ResteAFaire` et `SaisieResteAFaire`. Conflit probable avec la lane des onglets sur `templates/projets/staffing.html.twig` : le BE et la saisie partent d'abord, la carte attend les onglets.

## Comparaison à la maquette

Rapport : `var/mobile/comparaison/s9-j/rapport.md` (clair et sombre, 1 470 px) ; mesure à 375 px : `Tools/verifier-mobile.sh`, 0 défaut.

Pré-clôture du sprint 9 (lane O) : rapport `var/mobile/comparaison/s9-o/rapport.md` ; graphique de confrontation contrôlé à 375 px.

| Élément de la maquette | Livré | Écart admis et raison |
|------------------------|-------|-----------------------|
| Graphique par profil à 375 px (profils sans reste à faire saisi) | Étiquettes abrégées sous 600 px (« non saisi », « −12 j », « juste »), texte entier dans le tableau dessous | Pré-clôture du sprint 9 : « reste à faire non saisi » chevauchait les barres voisines ; l'état reste lisible sans la couleur (signe de l'écart, hachure) |
| Saisie : une ligne par profil, « Non saisi », champ en jours | Livré, clair, sombre, 375 px | Aucun |
| Saisie : panneau « Non ventilé » (Hérité) et texte d'avertissement | Livré | Aucun |
| Saisie : confirmation (« Enregistré », total qui passe de x à y) et résumé « N champs à corriger » avec le focus | Livré | Aucun |
| Saisie : tuile « Reste à faire du projet » | Livré par les cartes indicateurs de la fiche, déjà présentes au-dessus | Les cartes de la fiche remplacent la tuile isolée de la maquette ; la tuile « Lot » est dans le composant |
| Saisie : bouton « Annuler » | Non livré | Le formulaire n'a pas d'état à abandonner (aucun brouillon serveur) ; quitter la page suffit |
| Saisie : en-tête (fil, titre, onglets) | Livré par la fiche | La maquette met l'onglet Synthèse actif ; l'application met l'onglet de l'écran |
| Historique du lot | Conservé | Colonne « Profil » ajoutée (absente de la maquette) : exigée par la règle « Non ventilé » |
| Confrontation : trois tuiles, « Comment lire », graphique, tableau | Livré, clair, sombre, 375 px | Le titre de l'encadré « Comment lire » est en ligne avec son texte (composant Bandeau) |
| Confrontation : total « Projet » | Livré | Exclut les profils sans reste à faire saisi (CA-5, ADR-014) : la maquette y ajoutait le staffing du QA |
| Confrontation : écart à la fin contractuelle | Non affiché | Absent de la maquette ; reste dans l'API (`ecartSemainesFinContractuelle`) |
| Graphique : tableau de données | Conservé, replié derrière « Tableau de données » une fois le graphique tracé | Comportement du composant Graphique, lisible sans JavaScript |
| Onglet Staffing : autres blocs (8 semaines, besoins) | Conservés sous la carte | La maquette n'en montre pas ; ils restent utiles |

Décision du PO (02/01/2027) respectée : confrontation par profil comme la maquette. Les écarts de la fiche US-061 (quatre tuiles globales) sont levés.

## Réalisation sans écran (lane B, sprint 9)

Livré (back-end, sans écran) :

| Tâche | Livré |
|-------|-------|
| TASK-522 | `docs/adr/ADR-014-reste-a-faire-par-profil.md` (statut accepté, règles validées par le PO le 02/01/2027) |
| TASK-524 | migration `Version20270110020000` : index `(lot_id, profil_code, saisi_le DESC)`, aucune colonne ; `EXPLAIN` à 100 000 lignes non joint |
| TASK-525 | `ResteAFaireParProfil`, `ConfrontationParProfil`, `LigneConfrontation`, `SemaineAffectee::depuis` (domaine, tests unitaires aux bornes) |
| TASK-526 | `ResteAFaireRepository::dernieresDuProjet` (une requête `DISTINCT ON`) ; les affectations par profil viennent de `StaffingLecture::affectations` existante (profil déjà lu sur `collaborateur.profil_code`), donc deux lectures au total, `StaffingLecture` n'a pas été étendue |
| TASK-527 | `SaisirResteAFaire::profil` (422 sur le champ `profil` hors référentiel, 422 sur `jours` négatifs), `ConfrontationStaffing::parProfil`, `GET …/staffing` → `confrontationParProfil`, `POST …/restes-a-faire` accepte `profil` ; `docs/openapi.json` régénéré |
| TASK-529 | jeu fictif : PRJ-001 (Camille) ventilé en dev, chef de projet, architecte, testeur (total inchangé, architecte et testeur non couverts) ; les onze autres projets restent « non ventilés » |

Règles retenues : la saisie par profil remplace la saisie sans profil du lot partout (indicateurs, faits quotidiens, confrontation) ; « Non ventilé » à 0 j n'est pas affiché ; le total du projet exclut les profils sans reste à faire ; sans profil saisi, le total confronte toutes les affectations.

Écrans livrés par la lane J (TASK-528, 530, 531, 532) : saisie par lot et profil, carte de confrontation, Behat et parité. Historique de l'attente : TASK-523 (maquette), TASK-528 (saisie par lot et profil, Live Component `SaisieResteAFaire` à étendre : il enregistre aujourd'hui sans profil), TASK-530 (carte de confrontation par profil, graphique, tableau, encadré « Comment lire »), TASK-531 (Behat d'écran), TASK-532 (revue et comparaison maquette). Tableau « maquette → livré / écart admis » à remplir avec ces écrans.
