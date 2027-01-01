# US-049: Refactoriser les indicateurs de la BU selon l'OCP

## Métadonnées
- **ID**: US-049
- **EPIC**: EPIC-004
- **Sprint**: sprint-7-staffing_finance
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2026-12-31
- **Mis à jour**: 2026-12-31

## Traçabilité
- **Implements**: FR-018
- **Dépend de**: US-020
- **Bloque**: -
- **Maquette de référence**: Aucune : refactorisation sans changement visible.
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** développeur de La Fabrique,
**je veux** que chaque indicateur de la BU soit une stratégie et que les classes de lecture respectent la limite de taille,
**afin** de ajouter un indicateur sans modifier le code existant (règles 04 et 05).

## Écarts admis avec la maquette

- Aucun écart : les écrans, l'API et les valeurs affichées restent identiques, vérifié par des tests de caractérisation écrits avant le changement.

## Critères d'Acceptation

### CA-1 (nominal) : Comportement inchangé
```gherkin
GIVEN les tests de caractérisation de `ChiffresBuHandler` et de l'API des chiffres écrits avant la refactorisation
WHEN les indicateurs deviennent des stratégies
THEN ils passent sans modification, ainsi que les scénarios Behat de l'US-020
```

### CA-2 (nominal) : Ajout d'un indicateur
```gherkin
GIVEN une stratégie d'indicateur de test
WHEN elle est enregistrée
THEN elle apparaît dans le bloc sans modifier `IndicateurBu` ni le handler
```

### CA-3 (nominal) : Tailles
```gherkin
GIVEN les classes concernées
WHEN PHPStan et l'audit de taille s'exécutent
THEN aucune méthode ne dépasse 20 lignes et aucune classe 200 lignes dans `ChiffresBu`, `ChiffreBuVue`, `MoisChiffres` et `DbalChiffresBuLecture`
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| Domaine / Application | Interface `Indicateur`, une classe par indicateur, registre injecté par balise de service, plus aucun `match` sur le type |
| Qualité | PHPStan niveau max, Deptrac, Infection sur les nouvelles classes |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Audit technique du sprint 6, constat 5 (`audit-technique-s6.md`). Première tâche du sprint pour la lane B : les tuiles de l'US-044 en dépendent.

## Réalisation (sprint 7)

- **Stratégies** : l'enum `IndicateurBu` (7 `match`) est supprimée. `Application/ChiffresBu/Indicateur` (interface) et huit classes dans `Indicateurs/` (`Tace`, `Intercontrat`, `Conges`, `CaProduit`, `Marge`, `TjmRealise`, `Carnet`, `FacturationDuMois`) portent code, rang d'affichage, libellé, unité, formule, source, masquage, valeur, cible, opérandes, description, note de tuile, précision et lecture en k€.
- **Registre** : `RegistreIndicateurs` reçoit les indicateurs par la balise `app.indicateur_bu`, posée par `_instanceof` dans `config/services.yaml` (l'Application ne dépend pas de Symfony, Deptrac). Ajouter un indicateur = ajouter une classe qui implémente `Indicateur` ; le test `AjoutIndicateurTest` le prouve avec `IndicateurFactice` (CA-2).
- **Interface stable pour la lane D (écran Finance)** :
  - `DbalChiffresBuLecture` garde son constructeur `(Connection)` et le port `ChiffresBuLecture` (`chiffres(list<Periode>)`, `fraicheurs()`) inchangés.
  - `src/Statistiques/Infrastructure/Doctrine/Requetes/` : `MoisSql::depuis(list<Periode>)` fournit la table `mois(rang, debut, fin, ouvres)` (CTE) et ses paramètres ; `RequeteParMois` (abstraite) offre `lignes()` / `parRang()` ; `Valeurs` convertit les colonnes. Une classe par famille : `RequeteStaffing`, `RequeteProjets`, `RequeteCarnet`, `RequeteFacturation`. Mêmes requêtes SQL qu'avant, même nombre d'appels (quatre plus la fraîcheur) : aucun `EXPLAIN` à refaire, le texte SQL est déplacé tel quel.
  - `MoisChiffres` : les calculs des contrats (CA produit, marge, TJM, carnet) passent par `Domain/ProjetsDuMois` ; le constructeur et les méthodes publiques sont inchangés.
  - `ChiffreBuVue` délègue la tendance à `TendanceChiffreVue` (accessible par `vue.tendance`, `vue.indicateur`) ; son constructeur prend désormais l'`Indicateur` au lieu du code de la source.
- **Tailles** : `ChiffreBuVue` 246 → 174 lignes, `DbalChiffresBuLecture` 188 → 91 (`chiffres()` 15 lignes), `MoisChiffres` 124 lignes (méthodes ≤ 8 lignes), `IndicateurBu` supprimée (130 lignes).
- **Tests** : `ChiffresBuCaracterisationTest` (sept états × huit indicateurs, handler et vue, fichier `caracterisation.json`) et `ChiffresBuApiCaracterisationTest` (réponse API entière, `caracterisation-api.json`) écrits avant le changement et verts avant et après. Les seuls ajustements de tests existants sont les points de construction (`ChiffresBuHandler` reçoit le registre, `ChiffreBuVue` reçoit l'indicateur) ; aucune attente modifiée.
- **Mutation** : `src/Statistiques/Application/ChiffresBu` est ajouté aux sources d'Infection (`infection.json5`) ; MSI 100 % sur les mutants couverts (127 mutants, 4 délais dépassés).
- **Écart admis avec le brief** : le brief citait `RequetesTemps/Affectations/Contrats/Echeances` ; le SQL de staffing mélange temps, congés et affectations dans une seule requête, la découpe suit donc les requêtes existantes (`RequeteStaffing`, `RequeteProjets`, `RequeteCarnet`, `RequeteFacturation`) pour ne rien changer au SQL.
