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
- Décision du PO (02/01/2027, sprint 9) : une seule règle de calcul de la marge perdue d'un projet, `MargePerduProjet` (domaine Statistiques), lue par `MargePerdueHandler` (accueil : cumul des projets critiques, périmètre conservé) et par `ConsulterFinanceHandler` (tous les projets sous leur marge vendue). Fait (TASK-503, 504) : la règle, la liste `projetsSousMarge` de Finance (handler et API, triée par montant perdu, nulle quand les coûts sont masqués ; marge masquée pour le chef de projet et CA produit masqué pour l'administrateur testés dans l'API), `CoherenceAccueilDashboardsTest` comparant un projet critique des deux côtés. Fait (TASK-505, 506, sprint 9) : la tuile de l'accueil est nommée « Projets critiques » (valeur −35,4 k€ au format de la maquette) et renvoie vers `/finance#titre-projets-sous-marge` (« Voir tous les projets sous leur marge vendue ») ; Finance porte les tuiles « Marge perdue » (« Tous les projets sous leur marge vendue ») et « Projets sous leur marge vendue » (N sur M) et la liste triée par montant perdu (`projetsSousMarge`), avec ses états « Aucun projet sous sa marge vendue » et « La liste est masquée » (aucune marge ni euro). Les tâches reprises TASK-449 (faite au sprint 8, voir ci-dessus) et TASK-452 (revue de fidélité) sont remplacées par TASK-507. Les chiffres « Intercontrat » de l'accueil et du staffing viennent déjà du même handler (`ConsulterActiviteHandler`), sur deux fenêtres nommées (US-053).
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

Comparaison (lane H, sprint 9) : `accueil-directeur-marge-perdue`, `dashboard-finance-projets-sous-marge` (clair, sombre, mobile, aucun projet, masquée), rapport `var/mobile/comparaison/s9-h/rapport.md` ; `Tools/verifier-mobile.sh` à 375 et 1 470 px : 0 défaut (défilement, débordement, cibles < 44 px).

Pré-clôture du sprint 9 (lane O, décisions du PO du 02/01/2027) : rapport `var/mobile/comparaison/s9-o/rapport.md` sur l'accueil du directeur et Finance, clair et sombre.

| Élément de la maquette | Livré | Écart admis et raison |
|---|---|---|
| Accueil : tuile « Marge perdue » avec pastille « Projets critiques » et valeur −35,4 k€ | Oui, même libellé, pastille neutre, signe moins | Aucun |
| Accueil : note « Cumul des 3 projets critiques : marge vendue moins marge à terminaison » | Oui, avec le décompte des projets exclus | Note allongée des projets exclus (marge masquée ou non calculable) : information que la règle impose |
| Accueil : lien « Voir tous les projets sous leur marge vendue » | Oui, vers `/finance#titre-projets-sous-marge` | Aucun |
| Accueil : carte « Projets par santé » et « Atterrissage total » | Non livré | L'accueil garde sa maquette du sprint 6 (quatre tuiles) ; la maquette ne montre que la tuile « Marge perdue » (décision du PO) |
| Accueil : tableau « Projets critiques » (marge vendue, à terminaison, marge perdue par projet, total) | Oui, sous les tuiles, du plus grand montant perdu au plus petit ; cartes à 375 px | Décision du PO du 02/01/2027. Marges affichées à une décimale ; les projets exclus (marge masquée ou non calculable) n'y figurent pas, la tuile les compte |
| Accueil : coûts masqués | La tuile « Marge perdue » reste avec « Masquée · Coûts masqués », sans montant ni lien | Décision du PO du 02/01/2027 (comme Finance) ; le tableau « Projets critiques » est absent |
| Finance : tuile « Marge perdue » (44,9 k€, « Sous la vendue ») | Oui, « Aucune perte » quand la liste est vide | Aucun |
| Finance : tuile « Projets sous leur marge vendue » (9 sur 12) | Oui | Aucun |
| Finance : tuile « Dont projets critiques » | Oui (35,4 k€ · « 3 projets · montant repris sur l’accueil du directeur »), « Masquée » sans les coûts | Décision du PO du 02/01/2027. La santé vient du même fait quotidien que le dashboard Projets (lecture Statistiques, aucun nouveau port ni dépendance Deptrac) |
| Finance : tableau trié par montant perdu (projet, vendue, à terminaison, écart, montant perdu) | Oui, lignes vers la fiche projet, cartes à 375 px | Aucun |
| Finance : colonne « Santé » | Remplacée par « Marge » | Décision du PO du 02/01/2027 : états propres à la marge (« Conforme », « Sous la marge vendue » dès 2 points d'écart, « Très sous la marge vendue » dès 6) ; « Critique » reste réservé à la santé du projet. Valeurs de l'API inchangées |
| Finance : lien « Voir les projets critiques » | Oui, vers l'accueil | Lien simple (style des liens d'action), sans bouton à bordure |
| Finance : placement en tête de page | Non | Les tuiles et la liste suivent les graphiques existants de l'écran Finance (la maquette isole l'extrait) |
| Finance : état « Aucun projet sous sa marge vendue » | Oui | Aucun |
| Finance : état masqué « La liste est masquée » | Oui, sans aucun montant | Aucun |
| Thème sombre et mobile | Oui | Aucun |
