# ADR-003 — Modèle de statistiques séparé et faits quotidiens

- **Statut** : Accepté
- **Date** : 2026-12-28
- **Références** : CDC §10, §13 (ADR-03), NFR-001, NFR-003, NFR-020, FR-002, FR-017, FR-018

## Contexte

Les écrans affichent des indicateurs (atterrissage, dérive, marges, TACE, intercontrat, carnet) et leur tendance sur
12 mois, et doivent s'afficher en moins de 2 secondes. Chaque indicateur doit avoir une formule unique, commune à tous
les écrans (CDC §10). Les formules et les seuils ne sont pas encore validés par la finance : ils changeront.

## Décision

1. Une classe par indicateur du §10 dans `Statistiques\Domain`, pure (sans accès aux données), testée à 100 %. Écrans,
   API et alertes appellent ces classes ; aucun calcul d'indicateur ailleurs.
2. Deux tables de faits quotidiens, `fait_quotidien_projet` (projet × jour) et `fait_quotidien_personne`
   (collaborateur × jour), alimentées par le worker après chaque `ImportTermine` ou `ResteAFaireSaisi`, sur les seules
   périodes touchées.
3. Les faits sont **recalculables** à partir des données sources (`app:statistiques:recalculer --du --au`) : une formule
   corrigée se rejoue sans migration de données.
4. Dès le lot 0, même sur 6 mois fictifs, pour valider le modèle avant le lot 1.

## Alternatives

| Option | Raison du rejet |
|--------|-----------------|
| Calcul à la volée à chaque affichage | tendances 12 mois et chiffres BU trop coûteux au volume de référence ; risque de formules dupliquées dans les requêtes |
| Vues matérialisées PostgreSQL | formules en SQL, hors du domaine testé ; rafraîchissement global |
| Entrepôt ou outil BI séparé | disproportionné ; comparaison Power BI encore à mener (R-09) |

## Conséquences

- ✅ Accueil et tendances lisent des lignes précalculées : cible < 2 s tenable.
- ✅ Une formule, un test, un seul endroit à changer quand la finance valide.
- ⚠️ Décalage de quelques secondes entre une saisie et l'indicateur : l'écran affiche la fraîcheur (FR-031).
- ⚠️ Les mois clos (FIN-09, lot 1) demanderont de figer les faits d'un mois : prévu par la clé `(projet, jour)`.
