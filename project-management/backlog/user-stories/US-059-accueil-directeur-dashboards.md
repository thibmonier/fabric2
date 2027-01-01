# US-059: Accueil du directeur construit à partir des dashboards

## Métadonnées
- **ID**: US-059
- **EPIC**: EPIC-004
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 2
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-057
- **Dépend de**: US-057, US-058, US-055
- **Bloque**: -
- **Maquette de référence**: `accueil-directeur*.html`, `dashboard-*.html`
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** directeur de La Fabrique,
**je veux** que chaque chiffre de mon accueil soit celui de son dashboard,
**afin** de leur faire confiance sans recouper.

## Écarts admis avec la maquette

- Aucun écart visuel attendu : l'accueil garde sa maquette ; chaque tuile gagne un lien vers son dashboard.
- Le test de cohérence compare, pour chaque chiffre de l'accueil, la valeur lue sur le dashboard correspondant avec le même filtre par défaut (règle de l'ADR-012).

## Critères d'Acceptation

### CA-1 (nominal) : Chiffre identique
```gherkin
GIVEN l'accueil du directeur et les dashboards Projets, Staffing et Finance sur le même jeu de données
WHEN je compare chaque chiffre de l'accueil à celui de son dashboard
THEN les valeurs et les unités sont identiques
```

### CA-2 (nominal) : Un chiffre change, les deux changent
```gherkin
GIVEN une échéance facturée en plus
WHEN l'accueil et le dashboard Finance s'affichent
THEN la facturation en retard et le produit à facturer ont bougé des mêmes montants
```

### CA-3 (nominal) : Lien vers le dashboard
```gherkin
GIVEN une tuile de l'accueil
WHEN je la sélectionne
THEN j'arrive sur son dashboard, avec le filtre qui donne le même chiffre
```

### CA-4 (alternatif) : Coûts masqués
```gherkin
GIVEN les coûts masqués
WHEN l'accueil et les dashboards s'affichent
THEN ce qui est absent d'un dashboard l'est aussi de l'accueil
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Application | L'accueil appelle les handlers des dashboards, aucun calcul parallèle |
| Qualité | Test d'intégration de cohérence accueil / dashboards sur tout le tableau des chiffres |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Audit UX du sprint 7, constat 6 : trois « intercontrat » différents à l'écran. Le tableau des chiffres est ajouté à l'ADR-012.
