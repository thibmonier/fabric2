# US-039: Alimenter la carte « Facturation en retard » de l'accueil du directeur

## Métadonnées
- **ID**: US-039
- **EPIC**: EPIC-004
- **Sprint**: sprint-5-alertes_accueils
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-29
- **Mis à jour**: 2026-12-29

## Traçabilité
- **Implements**: FR-015
- **Dépend de**: US-009
- **Bloque**: -
- **Maquette de référence**: `accueil-directeur.html` (carte « Facturation en retard ») ; sa variante sombre `accueil-directeur-sombre.html` est à produire (TASK « Maquette sombre de l'accueil du directeur »), `design/maquettes/`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** que la carte « Facturation en retard » de mon accueil affiche le montant et l'ancienneté des échéances non facturées,
**afin** de voir d'un coup d'œil ce qui reste à facturer sans ouvrir chaque échéancier.

## Écarts admis avec la maquette

- Le jeu fictif de l'accueil du directeur reste celui du sprint 4 : le montant de la maquette (14 400 €) dépend de l'échéance « TMA catalogue » du jeu fictif.
- La carte « Finance » (CA produit, marge, carnet) de la maquette reste hors périmètre (US-020).
- CA-1 : la carte dit « N échéance(s) · X jours de retard » et nomme le projet de la plus ancienne en note (« TMA catalogue, la plus ancienne »), comme la maquette ; le lien « Voir l'échéancier » ouvre la fiche de ce projet à son bloc Échéancier.
- CA-4 : la carte n'existe que sur l'accueil du directeur (bloc absent pour le chef de projet) ; il n'y a pas de point d'API dédié, la carte n'est pas une ressource.
- Le montant n'est jamais masqué : seul le directeur voit cette carte et il voit les coûts (US-008).
- Les alertes lues sont celles déjà ouvertes (échéancier, puis moteur d'alertes US-016) ; le statut de l'échéance est relu, une échéance facturée ne compte plus avant la clôture de son alerte.

## Critères d'Acceptation

### CA-1 (nominal) : Montant et ancienneté
```gherkin
GIVEN des échéances prévues non facturées dont une depuis 8 jours
WHEN l'accueil du directeur s'affiche
THEN la carte « Facturation en retard » indique le montant cumulé et « projet · 8 jours de retard » pour la plus ancienne
```

### CA-2 (alternatif) : Rien en retard
```gherkin
GIVEN aucune échéance en retard
WHEN l'accueil du directeur s'affiche
THEN la carte indique « Aucune facturation en retard » et non plus « L'échéancier arrivera dans un prochain sprint »
```

### CA-3 (alternatif) : Échéance facturée
```gherkin
GIVEN une échéance en retard qui vient d'être facturée
WHEN l'accueil du directeur s'affiche
THEN son montant n'est plus compté
```

### CA-4 (erreur) : Accès du chef de projet
```gherkin
GIVEN le profil chef de projet
WHEN il appelle la facturation en retard de l'accueil du directeur
THEN il ne la reçoit pas (403 ou bloc absent), à l'écran comme dans l'API
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Carte `CarteKpi` de `templates/accueil/directeur.html.twig` ; libellés avec forme (pas la couleur seule), thème clair et sombre |
| Application | Requête de lecture sur les échéances en retard (alertes `echeance_non_facturee` ouvertes) ; aucune règle dans le gabarit |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Écart reporté de la démonstration du sprint 4 (dette « carte Facturation en retard non alimentée »). Réutilise `RecalculerEcheancesHandler`, `AlerteRepository` et `EcheanceRepository` livrés par US-009.
