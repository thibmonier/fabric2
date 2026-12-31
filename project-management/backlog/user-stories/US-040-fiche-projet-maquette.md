# US-040 : Fiche projet alignée sur la maquette, sous-écrans dédiés

- **Epic**: EPIC-005
- **Points**: 8
- **Priorité**: Must
- **Sprint**: sprint-6-bu_et_p1
- **Origine**: revue des écarts aux maquettes avant la clôture du sprint 5 (30/12/2026)

## User Story

En tant que chef de projet, je veux une fiche projet conforme à la maquette validée, afin de lire l'essentiel d'un coup d'œil et d'accéder aux détails par des écrans dédiés.

## Constat

La maquette (`design/maquettes/fiche-projet.html`) présente 4 indicateurs, le graphique d'atterrissage et les barres de staffing en tête, puis l'échéancier, le calcul de marge et les notes. Elle renvoie la saisie du reste à faire, le fil de notes, l'échéancier, le staffing et l'arbitrage vers des écrans dédiés (`saisie-reste-a-faire.html`, `fil-notes.html`, `echeancier-projet.html`, `staffing-projet.html`, `arbitrage.html`). L'application empile 12 sections sur une seule page, et l'indicateur « Facturé » affiche « Indisponible » malgré l'échéancier.

## Critères d'acceptation

```gherkin
Scénario: CA-1 la fiche suit la maquette
  Étant donné un projet du jeu fictif
  Quand le chef de projet ouvre sa fiche
  Alors il voit les 4 indicateurs, puis l'atterrissage et le staffing, puis l'échéancier, le calcul de marge et les notes, dans l'ordre de la maquette

Scénario: CA-2 les détails ont leurs écrans
  Quand il suit les liens de la fiche
  Alors la saisie du reste à faire, le fil de notes, l'échéancier, le staffing et l'arbitrage s'ouvrent chacun sur l'écran de sa maquette

Scénario: CA-3 l'indicateur facturé est alimenté
  Étant donné un projet avec des échéances facturées
  Alors l'indicateur « Facturé » affiche le montant facturé et sa part du contrat

Scénario: CA-4 parité et droits inchangés
  Alors l'API renvoie les mêmes données que les écrans, avec les mêmes droits et le même masquage des coûts (US-008)
```

## Métadonnées

- **ID**: US-040
- **EPIC**: EPIC-005
- **Sprint**: sprint-6-bu_et_p1
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Persona**: P-001 (chef de projet), P-002 (directeur)
- **Maquettes de référence**: `fiche-projet.html`, `fiche-projet-sombre.html`, `fiche-projet-marge-masquee.html`, `fiche-projet-marge-masquee-sombre.html`, `fiche-projet-sombre-graphiques-sombres.html`, `saisie-reste-a-faire(-sombre).html`, `fil-notes(-sombre).html`, `echeancier-projet(-sombre).html`, `staffing-projet(-sombre).html`, `arbitrage(-sombre).html`

## Décisions du PO (sprint-goal.md)

- « Facturé » est masqué comme la marge (US-008) : ni euro ni part du contrat quand la marge est masquée.
- Les sous-écrans se parcourent en navigation Turbo (Turbo Drive actif, aucun `data-turbo="false"`).

## Ordre de la fiche et routes (TASK-259)

Ordre des cinq blocs de la fiche, celui de `fiche-projet.html` : 1. en-tête (nom, badge de santé, bouton du point hebdomadaire) puis les 4 indicateurs ; 2. atterrissage et barres de staffing ; 3. échéancier (résumé) ; 4. calcul de la marge ; 5. notes et décisions (dernières notes). Un résumé et un lien mènent à chaque sous-écran, tous réservés au `ProjetVoter` (404 hors périmètre, comme la fiche) :

| Sous-écran | Route | Nom | Lien depuis la fiche |
|---|---|---|---|
| Saisie du reste à faire et historique | `/projets/{id}/reste-a-faire` | `projet_reste_a_faire` | carte « Atterrissage » : « Saisir le reste à faire » |
| Fil de notes | `/projets/{id}/notes` | `projet_notes` | « Tout le fil » |
| Échéancier | `/projets/{id}/echeancier` | `projet_echeancier` | « Voir l'échéancier » |
| Staffing | `/projets/{id}/staffing` | `projet_staffing` | « Voir le staffing » |
| Demande d'arbitrage | `/projets/{id}/arbitrage` | `projet_arbitrage` | « Demander un arbitrage » ou état de la demande |

Chaque sous-écran porte « ← Retour à la fiche ».

## Écarts admis avec la maquette

- Aucune maquette mobile de la fiche : la mise en page à 375 px est couverte par `Tools/verifier-mobile.sh` (pas de défilement horizontal de la page).
- « Détail des formules » n'est pas dans la maquette : il est conservé (attributs `data-*` et parité API) dans un `<details>` replié de la carte « Calcul de la marge ».
- Staffing de la fiche : barres « Ferme » et « Provisoire » par semaine (données du staffing existant) ; les séries « Besoin » et « Besoin non couvert » de la maquette ne sont pas modélisées (hors périmètre, aucun chiffre inventé). Le sous-écran garde en plus les deux tableaux par personne et par profil.
- Échéancier de la fiche : les cinq premières échéances par date et l'alerte ; le sous-écran donne toutes les lignes et les totaux.
- Notes de la fiche : les trois dernières, en lecture seule ; publication, recherche et filtre sont dans `/notes`. Carte « Demande d'arbitrage » (état de la plus récente demande et lien) ajoutée : la maquette renvoie à `arbitrage.html` sans résumé.
- Lien « Saisir le reste à faire » sous les indicateurs : la maquette n'a pas de lien, le sous-écran doit rester atteignable.
- `/projets/{id}/historique` est le fragment du cadre Turbo (sans gabarit de page) : il répond désormais avec le premier lot quand `lot` est absent (404 auparavant) ; les 404 pour un lot d'un autre projet sont conservés.
- Données fictives et valeurs : celles du jeu de fixtures, pas celles de la maquette (« Portail adhérents »).
- Les thèmes clair, sombre et « graphiques sombres » sont ceux de la coque existante.
- Nombres (revue du coordinateur, sprint 6) : jours arrondis à l'entier, montants sans centimes et insécables, pourcentages à une décimale (`jours_entiers`, `euros`, `pourcentage`, `nombre_fiche`), seulement à l'affichage des indicateurs, sous-lignes, calcul de la marge et échéancier. Le détail des formules (parité avec l'API) garde ses deux décimales, de même que les saisies et l'historique du reste à faire (ce qui a été saisi doit se relire tel quel) et le staffing (demi-journées).
- Sous-lignes : « 214 consommés + 146 restants, pour 320 vendus » sans unité comme la maquette ; « jours » est dit aux lecteurs d'écran (texte masqué).
- Atterrissage : la dérive est un badge (« +12,5 % ») à côté de la valeur, état selon les seuils de la règle d'alerte « dérive du budget » (à surveiller dès 5 %, critique dès 10 % par défaut) ; sous le seuil ou négative, badge « Sous contrôle » (la maquette n'a que le cas critique). La dérive en jours reste dite aux lecteurs d'écran, plus de ligne visible « Dérive : … ».
- Comparaison des captures 1 470 px clair et sombre à `fiche-projet` et `fiche-projet-sombre` (sprint 6, `Tools/verifier-mobile.sh`, 0 défaut) : jours, montants, pourcentages et badge de dérive identiques au format de la maquette. Écarts restants : la note de la carte « Marge à terminaison » garde ses libellés (« Marge vendue : 34,1 % », « Écart de marge : 11,6 points » et son statut en toutes lettres) au lieu de « Vendue à 35,9 % · écart de −8,0 points » ; graphique de staffing à barres horizontales (voir plus haut).
- Ligne « Marge à terminaison » du calcul de la marge : le pourcentage seul ; la maquette ajoute le montant en euros (« 57 200 € · 27,9 % »), non calculé par l'application aujourd'hui (aucun chiffre inventé, à ajouter avec le calcul côté domaine).

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| TASK-259 | DOC | Ordre des sections, routes, écarts, fiche au format | 1,5h |
| TASK-260 | BE | Indicateur « Facturé » alimenté (écran et API, masquage) | 3h |
| TASK-261 | FE-WEB | Fiche en 5 blocs, résumés et liens | 4h |
| TASK-262 | BE | Contrôleur des 5 sous-écrans, droits | 3h |
| TASK-263 | FE-WEB | Sous-écran reste à faire et historique | 4h |
| TASK-264 | FE-WEB | Sous-écran fil de notes | 2,5h |
| TASK-265 | FE-WEB | Sous-écran échéancier | 3h |
| TASK-266 | FE-WEB | Sous-écran staffing | 3h |
| TASK-267 | FE-WEB | Sous-écran demande d'arbitrage | 2,5h |
| TASK-268 | TEST | Behat, parité, non-régression | 4h |
| TASK-269 | REV | Revue DoD et comparaison aux maquettes | 1h |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

11/11 tasks réalisées (100 %) <!-- dérivé de .bmad/sprint-status.yaml, mis à jour en fin de lane -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [x] Tous les critères d'acceptation validés (CA-1 à CA-4 : `features/projet/sous-ecrans.feature`, `fiche-projet.feature`, parité `IndicateursPariteTest`)
- [x] Rouge d'abord : commits `test(...)` avant `feat/fix(...)` pour « Facturé » et les droits des sous-écrans ; le déplacement des blocs (fiche, sous-écrans) a été fait avec les scénarios existants adaptés d'URL, les scénarios d'ordre et de liens étant ajoutés avec lui
- [x] Tests unitaires, intégration et Behat passent (`composer quality`)
- [x] Droits écran et API (CP et DP), masquage des coûts (US-008) y compris « Facturé »
- [x] Fiche et cinq sous-écrans relevés à 375 et 1 470 px, clair et sombre (aucun défilement horizontal) ; comparaison à la maquette au navigateur pour la fiche en clair
- [x] Aucun `style=` dans templates/ ; OpenAPI exporté (`facture` dans `GET /api/v1/projets/{id}/indicateurs`)
- [ ] Revue du Product Owner et démonstration sur demo

