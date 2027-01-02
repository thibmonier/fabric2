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

- Aucun écart visuel attendu : l'accueil garde sa maquette ; les tuiles « Marge perdue » et « Intercontrat » gagnent un lien (« Voir la finance », « Voir le staffing ») ; la tuile « Facturation en retard » garde son lien vers l'échéancier du projet le plus en retard.
- Fait : la facturation en retard de l'accueil est lue par `FinanceLecture::retard`, la même lecture que l'écran Finance (`FacturationEnRetardHandler`, niveau orange puis rouge selon les seuils d'échéance) ; `EcheanceRepository::enRetardAvecAlerte` et `EcheanceEnRetard` sont supprimés (code mort). La santé du dashboard Projets est le dernier calcul de santé, comme l'accueil.
- Décision du PO (02/01/2027, sprint 9) : une seule règle de calcul de la marge perdue d'un projet, `MargePerduProjet` (domaine Statistiques), lue par `MargePerdueHandler` (accueil : cumul des projets critiques, périmètre conservé) et par `ConsulterFinanceHandler` (tous les projets sous leur marge vendue). Fait (TASK-503, 504) : la règle, la liste `projetsSousMarge` de Finance (handler et API, triée par montant perdu, nulle quand les coûts sont masqués ; marge masquée pour le chef de projet et CA produit masqué pour l'administrateur testés dans l'API), `CoherenceAccueilDashboardsTest` comparant un projet critique des deux côtés. Attend l'écran (TASK-502 maquette, TASK-505) : libellé du périmètre de chaque chiffre, lien de la tuile de l'accueil vers la liste de tous les projets, liste des projets sous marge vendue sur Finance (lire `projetsSousMarge`). Les chiffres « Intercontrat » de l'accueil et du staffing viennent déjà du même handler (`ConsulterActiviteHandler`), sur deux fenêtres nommées (US-053).
- La santé des projets de l'accueil (`SyntheseProjetsHandler`) n'est pas remplacée par `ConsulterDashboardProjetsHandler` : la liste porte aussi les indicateurs de la fiche ; leur cohérence est testée (projets critiques identiques).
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

## Comparaison à la maquette

Comparaison (lane C) : accueil du directeur comparé à `accueil-directeur` (rapport `var/mobile/comparaison/s8-c/rapport.md`), différences de titres et de colonnes identiques à celles d'avant le sprint ; axe-core 0 violation.
