# US-048: Écran « Finance » du directeur

## Métadonnées
- **ID**: US-048
- **EPIC**: EPIC-004
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 4
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-018, FR-057
- **Dépend de**: US-009, US-020, US-039
- **Bloque**: -
- **Maquette de référence**: `dashboard-finance.html` (clair) ; `dashboard-finance-sprint7-sombre.html` et `dashboard-finance-mobile.html` à produire (TASK UX)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** un écran « Finance » dans le menu, avec le CA produit, la marge, le carnet, la facturation et le détail par projet,
**afin** de voir ce que l'entité produit, facture et gagne.

## Écarts admis avec la maquette

- Hors périmètre, listés dans la fiche : « Exporter en CSV » ; filtre « Site » (donnée absente) ; filtre « Type de projet » limité aux types connus ; impression (FR-060).
- La marge, le coût et la marge perdue sont masqués selon `MasquageCouts` (US-008) : les colonnes disparaissent, aucun chiffre déduit.

### Écarts constatés à la livraison (sprint 7)

- Retirés du sprint (décision du PO) : pipeline, simulation de scénario, export CSV, filtre « Site ».
- Sections « Factures à émettre » et « Poids des clients » de la maquette `dashboard-finance-sprint7.html` : livrées en fin de sprint sur décision du PO (voir « Factures à émettre et poids des clients » ci-dessous).
- Alignement sur la maquette (lane G) : graphiques en colonnes sur la carte (fond transparent, jetons du thème), bande de cible (cible de l'ADR-009) et ▲ sur les mois sous la cible, échéancier en colonnes empilées (« à facturer » hachuré), étiquettes arrondies au k€, alternative accessible repliée, « Filtrer » compact et « Réinitialiser » seulement avec un filtre actif, pastilles ◆ critique / ▲ vigilance / ● conforme dans le tableau. Écarts restants : la légende ne porte pas d'entrée « Mois sous la cible » (le ▲ est dit dans le titre) ; l'axe écrit l'année sous le premier mois et sous chaque janvier ; les mois futurs de l'échéancier ne sont pas montrés (les échéances futures ne sont pas lues par période) ; « Factures à émettre » et « Poids des clients » livrés ensuite.
- Filtres : formulaire GET (bouton « Filtrer », comme l'écran des alertes) et non Live Component ; l'adresse porte `periode`, `client`, `type`, `tri` et `ordre`. Un filtre hors liste répond 404 à l'écran, 422 à l'API.
- Périodes : « 12 derniers mois », « Année en cours » (janvier au mois courant) et « Trimestre » (trimestre civil au mois courant). L'échéancier suit les mêmes mois : il ne montre pas les mois futurs (la maquette montre « d'ici juin »).
- Tableau : produit et facturé portent sur la période, les marges et le carnet sont cumulés à date ; seuls les projets actifs sur la période y figurent. « Reste à facturer » = max(0, produit − facturé), l'excédent est une « Avance de X k€ » en toutes lettres.
- Statuts de la marge : critique à partir de 6 points d'écart, vigilance à partir de 2 (choix du PO), en constantes de `StatutMargeFinance` (à passer en base quand la finance valide, D5).
- Tuile du CA produit : la cible de 240 à 320 k€ (ADR-009) n'est jugée que sans filtre client ni type ; la maquette affiche 150 à 200 k€ sur un jeu fictif (écart déjà noté à l'ADR-012).
- Masquage : le nombre de personnes qui fonde la décision est celui des temps des projets filtrés ; le directeur voit toujours les marges, l'administrateur jamais (politique de l'US-008).
- Graphiques : composant `Graphique` existant (lignes pour le CA avec la cible en pointillé, barres horizontales empilées pour l'échéancier, au lieu de colonnes verticales).

### Factures à émettre et poids des clients (décision du PO, fin de sprint 7)

- **Factures à émettre** (« Par date ») : les échéances non facturées (statuts `prevue` et `a_facturer`, les mêmes que la tuile « En retard de facturation », US-039), passées ou à venir, par date prévue croissante : les retards d'abord. Cinq lignes au plus (`FacturesAEmettre::LIMITE`) : projet, date `jj/mm`, montant en euros ; une date passée est écrite « ◆ jj/mm · N jours de retard » (« 1 jour » au singulier). Au-delà, le sous-titre dit le nombre d'échéances restantes et le total de toutes.
- **Poids des clients** : les clients classés par montant des contrats des projets actifs, barres proportionnelles (le premier client pleine largeur) avec le pourcentage en texte. N = 5 comme la maquette (`PoidsClients::PREMIERS`) ; le titre est « N clients font X % de l'activité », X étant la part cumulée des N premiers, arrondie sur les montants exacts (elle peut différer d'un point de la somme des parts affichées) ; moins de cinq clients : tous, « 1 client fait 100 % » pour un seul. Projet actif : montant de contrat positif et fin prévue inconnue ou non passée (pas de statut de projet en base).
- **Effet des filtres** : ni l'un ni l'autre ne dépend de la période (état « à date », comme le retard). Le filtre **type** s'applique aux deux blocs ; le filtre **client** s'applique aux factures à émettre mais pas au poids (un seul client ferait toujours 100 %).
- **API** : `aEmettre` (`nombre`, `total`, `echeances[]` : `projet`, `date`, `montant`, `joursRetard`) et `poidsClients` (`nombre`, `partCumulee`, `clients[]` : `nom`, `montant`, `pourcent`), même handler que l'écran.
- **Masquage** : montants de vente (contrats et échéances), non masqués : ils ne dépendent pas du CA produit (voir « Masquage du CA produit » ci-dessous) ; le point de décision unique reste `ConsulterFinanceHandler::blocsVentes()`.
- **États vides** : « Aucune échéance importée. » et « Aucun contrat actif importé. » (sous-titre « Non disponible »), comme la maquette `-aucune-donnee`.
- Le jeu fictif remplit déjà les deux blocs (échéances passées et futures non facturées, quatre clients sous contrat forfaitaire) : aucune fixture ajoutée, donc quatre clients et non cinq comme la maquette. Lecture : deux requêtes de plus (sept au total, `FinancePerformanceTest`).

### Masquage du CA produit pour l'administrateur (décision du PO, 01/01/2027)

Décision : « masque le CA produit partout pour l'administrateur » (constat n° 1 de l'audit de sécurité du sprint 7). Le CA produit est un résultat sensible au même titre que les marges : il suit le masquage de l'US-008 (`MasquageCouts`, même motif affiché), appliqué dans `ConsulterFinanceHandler` avant tout DTO (l'API renvoie null avec le motif `masque`, comme les marges). Le directeur voit tout. Règle : masquer le CA produit et tout ce qui permet de le retrouver ; ne pas masquer ce qui n'en dépend pas.

| Élément de `/finance` et de l'API | Décision | Raison |
|---|---|---|
| Tuile « CA produit » (`caProduit`, `niveauCa`) | masqué | c'est le CA produit |
| Série mensuelle du graphique de production, `mois[].caProduit` | masqué (carte remplacée par le motif) | c'est le CA produit, mois par mois |
| Bande de cible (`cible`), repères ▲, « N mois sur 12 dans la cible » | masqués | disent quels mois sont sous ou dans la cible, donc le CA produit par tranche |
| Colonne « Produit » du tableau (`projets[].produit`) et tri par produit | masqués ; le tri par produit ou par marge perdue retombe sur le contrat, décroissant | la valeur, puis l'ordre des valeurs |
| Tuile « Produit, reste à facturer » (`resteAFacturer`), colonne « Reste à facturer » et « Avance de X k€ » (`avance`) | masqués | reste = produit − facturé : avec le facturé, on retrouve le produit |
| Carnet de commandes, jours signés | visibles | contrat × (1 − avancement en jours), sans le CA produit |
| Facturé, échéancier (« restent à facturer »), retard de facturation | visibles | montants des échéances signées, indépendants du produit |
| Colonne « Contrat » | visible | montant signé |
| « Factures à émettre », « Poids des clients » (`blocsVentes()`) | visibles | échéances et contrats, sans lien avec le produit |

Limite assumée (`shortcut`) : l'état « Aucune donnée à afficher » se déduit du CA produit du mois, nul pour l'administrateur ; sans projet, sans carnet et sans retard, l'écran de l'administrateur montre ses tuiles masquées et le tableau vide plutôt que ce message.

### Complément à l'ADR-012 (à intégrer à la fusion)

Section Finance : le statut de marge d'un projet est « critique » à partir de 6 points d'écart entre marge vendue et marge à terminaison, « vigilance » à partir de 2, « conforme » en dessous ; la marge perdue d'un projet est l'écart positif appliqué au contrat (formule existante). Le filtre « type » est limité à forfait et régie. Les amendements de l'ADR-012 (commit 22bf845) ne portent que sur le Staffing : les formules Finance sont inchangées.

## Critères d'Acceptation

### CA-1 (nominal) : Entrée du menu et écran
```gherkin
GIVEN un directeur connecté
WHEN il ouvre « Finance » depuis le menu latéral
THEN l'écran affiche le CA produit du mois face à la cible, la marge à terminaison, le carnet, le produit à facturer et la facturation en retard
```

### CA-2 (nominal) : Graphiques sur 12 mois
```gherkin
GIVEN douze mois d'historique
WHEN l'écran s'affiche
THEN le CA produit par mois est tracé avec la cible de 240 à 320 k€ et l'échéancier signé distingue facturé et à facturer
```

### CA-3 (nominal) : Marge et facturation par projet
```gherkin
GIVEN des projets avec contrat, produit, facturé et marge
WHEN l'écran s'affiche
THEN le tableau est trié par marge perdue décroissante avec son total, et chaque ligne renvoie à la fiche projet
```

### CA-4 (alternatif) : Filtrer par période et par client
```gherkin
GIVEN la période « 12 derniers mois »
WHEN le directeur choisit « Trimestre » et un client
THEN les totaux, les graphiques et le tableau suivent le filtre
```

### CA-5 (alternatif) : Coûts masqués
```gherkin
GIVEN les coûts masqués pour le profil
WHEN l'écran s'affiche
THEN la marge à terminaison, la marge vendue et la marge perdue sont absentes, le produit et la facturation restent
```

### CA-6 (erreur) : Chef de projet
```gherkin
GIVEN un chef de projet connecté
WHEN il tente d'ouvrir `/finance` ou `GET /api/v1/bu/finance`
THEN l'accès est refusé (403)
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Écran, filtres, deux graphiques ECharts, tableau triable, thèmes clair et sombre, 375 px |
| API (API Platform) | `GET /api/v1/bu/finance?periode=&client=&type=` mêmes handler et voter que l'écran, RFC 9457 |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Réutilise les formules de l'US-020 (`CaProduit`, `CarnetCommandes`, `MargeBu`), la facturation en retard de l'US-039 et la marge perdue existante. Pas de nouvelle table.
