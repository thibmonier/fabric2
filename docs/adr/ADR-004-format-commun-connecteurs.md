# ADR-004 — Format commun des connecteurs et secours par fichier

- **Statut** : Accepté
- **Date** : 2026-12-28
- **Références** : CDC §13 (ADR-04), INT-01, INT-04, INT-05, FR-020 à FR-022, FR-031, FR-032, PT-01, PT-03

## Contexte

Les données viennent de plusieurs outils (Everwin, Float, puis GitLab, SharePoint, Salesforce). La recherche n'a trouvé
aucune API publique documentée pour Everwin : l'export par fichier est la voie la plus probable. Float a une API, mais
le connecteur ne doit jamais écrire. Un import doit pouvoir être rejoué sans doublon (INT-04) et un fichier doit suivre
le même contrôle qu'une API (INT-05). Les identifiants diffèrent d'un outil à l'autre (INT-01).

## Décision

Toute source passe par le même pipeline du module Integration :

1. **Adaptateur** (`SourceAdapter`) : lit la source (CSV, API Float) et produit un `LotImport` au format commun
   (source, type d'objet, lignes avec `cle_source`, empreinte SHA-256 du lot).
2. **Validation** : schéma, types, bornes ; une ligne invalide devient une anomalie, pas une erreur fatale.
3. **Correspondance** : chaque `cle_source` est traduite en identifiant interne via `correspondance` ; une clé inconnue
   devient une anomalie `identifiant_inconnu` à traiter par l'administrateur.
4. **Application** : écriture en `upsert` sur `(source_id, cle_source)`, en transaction par paquet ; un lot dont
   l'empreinte est déjà appliquée est ignoré. Publication d'`ImportTermine`.

Le format commun CSV (en-têtes, séparateur `;`, UTF-8, décimales `.`) est documenté et versionné avec un exemple par
type d'objet. L'adaptateur Float (P1) utilise un client HTTP qui refuse tout verbe autre que `GET` avant l'envoi.

## Alternatives

| Option | Raison du rejet |
|--------|-----------------|
| Un connecteur spécifique par outil, écrivant directement dans le modèle | contrôles et idempotence dupliqués, fichier et API traités différemment (contraire à INT-05) |
| ETL externe | outil de plus à exploiter, logique de correspondance hors du domaine testé |

## Conséquences

- ✅ Le prototype démarre sans aucune API (CSV fictifs) ; un vrai export Everwin s'ajoute par un adaptateur de colonnes.
- ✅ Rejeu sûr, anomalies visibles, même contrôle quelle que soit la source.
- ⚠️ Le format réel d'Everwin reste inconnu (PT-01) : le premier export réel peut demander un adaptateur de colonnes.
- ⚠️ Les correspondances doivent être maintenues par un humain : écran dédié dès le lot 0.
