# US-044: Sous-lignes des tuiles de la BU

## Métadonnées
- **ID**: US-044
- **EPIC**: EPIC-004
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-018
- **Dépend de**: US-020
- **Bloque**: -
- **Maquette de référence**: `chiffres-bu.html`, `chiffres-bu-sombre.html`, `chiffre-bu-detail*.html`, `accueil-directeur*.html`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** que les tuiles « Facturation du mois » et « Intercontrat » aient leur sous-ligne comme la maquette,
**afin** de voir d'un coup d'œil ce qui est prévu au mois et combien de personnes sont sans mission.

## Écarts admis avec la maquette

- La sous-ligne du TJM garde « CA produit ÷ jours valorisés » (ADR-009) : écart admis du sprint 6 maintenu.
- Les sous-lignes sont masquées avec les coûts quand elles en révèlent (aucune ne le fait ici : le prévu est un montant facturé).

## Critères d'Acceptation

### CA-1 (nominal) : Facturation du mois
```gherkin
GIVEN des échéances prévues et facturées sur le mois courant
WHEN l'accueil du directeur s'affiche
THEN la tuile « Facturation du mois » ajoute « 110 000 € prévus au mois · 79 % à date » sous sa valeur
```

### CA-2 (nominal) : Personnes sans mission
```gherkin
GIVEN trois personnes facturables sans affectation sur la semaine
WHEN l'accueil du directeur s'affiche
THEN la tuile « Intercontrat » ajoute « 3 personnes sans mission »
```

### CA-3 (alternatif) : Aucune échéance prévue
```gherkin
GIVEN aucune échéance prévue sur le mois
WHEN l'accueil du directeur s'affiche
THEN la sous-ligne dit « Aucune échéance prévue » et jamais « 0 % à date »
```

### CA-4 (alternatif) : Aucune personne sans mission
```gherkin
GIVEN toutes les personnes facturables affectées
WHEN l'accueil du directeur s'affiche
THEN la sous-ligne dit « Personne sans mission »
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Sous-lignes de `ChiffresBu`, texte pour lecteur d'écran, thèmes clair et sombre |
| API (API Platform) | `GET /api/v1/bu/chiffres` expose le prévu du mois, le pourcentage à date et le nombre de personnes sans mission |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Écarts consignés dans `US-020-chiffres-bu.md` et dans la revue du sprint 6. Dépend de la refactorisation OCP (US-049) : les deux touchent `IndicateurBu`.

## Réalisation (sprint 7)

- **Lecture** : `ComplementsMois(prevu, sansMission)` accompagne `MoisChiffres` (nul quand la lecture ne le fournit pas). `RequetePrevu` somme les échéances dont la date prévue tombe dans le mois entier, tous statuts confondus (une seule requête jointe aux mois, sans sous-requête corrélée) ; `RequeteSansMission` réutilise la règle de l'activité sur quatre semaines (`ActivitePersonneSemaine::categorie`) pour la semaine du lundi de la fin de période. EXPLAIN ANALYZE sur 100 000 échéances : 10 ms pour six mois (bitmap scan sur l'index `(projet_id, date_prevue)`), aucune migration nécessaire.
- **Application** : `Indicateur::sousLigne()` (nul par défaut) ; `FacturationDuMois` dit « 110 000 € prévus au mois · 79 % à date » (facturé ÷ prévu, 0 % seulement quand du prévu existe) ou « Aucune échéance prévue » ; `Intercontrat` dit « 3 personnes sans mission », « 1 personne sans mission » ou « Personne sans mission », et rien sans personne facturable ni staffing importé sur le mois. Aucun masquage : le prévu est un montant facturé.
- **API** : `GET /api/v1/bu/chiffres` ajoute `sousLigne: {texte, mesures}` à chaque chiffre (nul sinon) ; mesures `prevuDuMois`, `pourcentageADate`, `personnesSansMission`. OpenAPI exporté.
- **Écran** : la sous-ligne est la note de la tuile (comme la maquette : « 3 personnes sans mission · décembre : 8,9 % ») ; le détail d'un chiffre l'affiche sous la valeur (`data-chiffre-sous-ligne`).
- **Écarts admis** : la sous-ligne du TJM garde « CA produit ÷ jours valorisés » (ADR-009). Le détail n'a pas de maquette pour la sous-ligne : elle reprend le style des notes de tuile. Comparaison `--maquette` (accueil et détail, clair et sombre) : seules les différences de page (autres blocs de l'accueil, colonnes du tableau de tendance) apparaissent ; les tuiles « Facturation du mois » et « Intercontrat » portent le texte de la maquette.
- **Limite** : la semaine jugée est celle de la fin de période (aujourd'hui pour le mois en cours, dernière semaine pour un mois clos).
