# US-046: Écran « Staffing et ressources » du directeur

## Métadonnées
- **ID**: US-046
- **EPIC**: EPIC-004
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 6
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-017, FR-057
- **Dépend de**: US-010, US-019, US-020
- **Bloque**: -
- **Maquette de référence**: `dashboard-staffing.html` (clair) ; `dashboard-staffing-sprint7-sombre.html` et `dashboard-staffing-mobile.html` à produire (TASK UX) ; `staffing-projet*.html` pour la ligne « Besoin »
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** un écran « Staffing et ressources » dans le menu, avec la charge, la capacité, les personnes à traiter et les besoins par profil,
**afin** de voir qui est disponible, où il manque du monde et jusqu'où l'activité est couverte.

## Écarts admis avec la maquette

- Hors périmètre, listés dans la fiche : bouton « Simuler un scénario » ; filtre « Site » (la donnée n'existe pas) ; série « Affaires en vente, pondérées » (aucune donnée de pipeline) ; boutons d'action « Proposer », « Chercher », « Confirmer » (liste en lecture seule).
- La valeur « Besoins non couverts » vient des besoins déclarés (US-047) : sans besoin déclaré, la tuile dit « Aucun besoin déclaré », jamais « 0 j ».
- Décisions du PO appliquées : titre du graphique recalculé sur l'activité ferme et provisoire (sans affaires en vente) ; seuils d'occupation 80 % et 100 % en base (`seuil`, `occupation_sous_charge` et `occupation_surcharge`).
- Écarts réalisés à la livraison (maquette `dashboard-staffing-sprint7`) : filtres en formulaire GET (adresse partageable) au lieu d'un composant Live, bouton « Filtrer » compact et lien « Réinitialiser » seulement quand un filtre est actif ; la tuile TACE porte l'entité entière, non filtrée par profil (`shortcut` dans le gestionnaire) ; intercontrat libellé « À surveiller / Critique » (statuts du projet) au lieu de « Vigilance » ; capacité et écart en personnes-équivalent (5 j par personne, arrondi) ; congés affichés « Congés » sans motif, jamais « Non disponible » sur une personne sans affectation.
- Alignement sur la maquette après revue (lane F) : colonnes verticales empilées avec trait de capacité et écart au-dessus (type `colonnes` du composant `Graphique`, surface « carte », fond transparent, valeurs à la française) ; alternative accessible repliée et discrète ; deux colonnes (personnes à traiter | profils et à traiter) ; pastilles d'occupation (« Libre », « Congés » en pointillé, ▲ au-dessus de 100 %) ; titre du bloc des profils « Les profils libres (ne) couvrent (pas tous) les besoins » et écart « +N j libres » / « ◆ −N j manque ». Écarts restants admis : série « Affaires en vente, pondérées » et « Capacité libre » absente du graphique (aucune donnée de pipeline), « Actions attendues » nommé « À traiter » (lecture seule), pas de filtre « Site », pas de colonne « site » dans les personnes, pas de bouton « Simuler un scénario ».
- Limite assumée : deux besoins du même profil qui se chevauchent sur un projet voient chacun toutes les affectations (`shortcut` dans `LigneCouverture`).

## Critères d'Acceptation

### CA-1 (nominal) : Entrée du menu et écran
```gherkin
GIVEN un directeur connecté
WHEN il ouvre « Staffing et ressources » depuis le menu latéral
THEN l'écran affiche l'intercontrat, le TACE, les congés et les besoins non couverts, puis la charge contre la capacité par semaine
```

### CA-2 (nominal) : Personnes à traiter
```gherkin
GIVEN une personne libre, une sous-chargée et une au-dessus de 100 % sur l'horizon
WHEN l'écran s'affiche
THEN chacune apparaît avec son taux par semaine, le libellé « Libre » ou le pourcentage, et les congés sans motif
```

### CA-3 (alternatif) : Changer d'horizon et de profil
```gherkin
GIVEN l'horizon de 12 semaines
WHEN le directeur choisit « 4 semaines » et le profil « QA »
THEN les chiffres, le graphique et les tableaux suivent le filtre et l'adresse de la page le conserve
```

### CA-4 (erreur) : Chef de projet
```gherkin
GIVEN un chef de projet connecté
WHEN il tente d'ouvrir `/staffing` ou `GET /api/v1/bu/staffing`
THEN l'accès est refusé (403) et l'entrée n'apparaît pas dans son menu
```

### CA-5 (alternatif) : Données absentes
```gherkin
GIVEN aucune affectation importée
WHEN l'écran s'affiche
THEN chaque bloc dit « Non disponible » avec la fraîcheur de la source, jamais zéro
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Écran, filtres (profil, horizon) par Live Component, graphique ECharts, tableaux lisibles sans JavaScript, thèmes clair et sombre, 375 px |
| API (API Platform) | `GET /api/v1/bu/staffing?profil=&horizon=` mêmes handler et voter que l'écran, RFC 9457 |
| Base de données | Index sur `affectation(semaine)` et `absence(semaine)` si `EXPLAIN` en montre le besoin |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Lecture seule, en Statistiques (comme l'activité à 4 semaines, US-019). `capacite_hebdo_jours` et les absences donnent la capacité ; `affectation.nature` donne ferme et provisoire ; `collaborateur.profil_code` le profil. Site et pipeline n'existent pas : voir les écarts admis.
