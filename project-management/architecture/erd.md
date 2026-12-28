# Modèle de données — lot 0

Référence : [tech-spec.md](../tech-spec.md) § 3, [ADR-003](../../docs/adr/ADR-003-faits-quotidiens.md), [ADR-004](../../docs/adr/ADR-004-format-commun-connecteurs.md).

Conventions : UUID v7 (`uuid`) ; montants `numeric(14,2)` ; jours `numeric(8,2)` ; dates `date` ; horodatages `timestamptz` ;
`saisi_par` / `saisi_le` sur toute valeur saisie ; `source_id` + `cle_source` uniques sur toute donnée importée.

```mermaid
erDiagram
    CLIENT {
        uuid id PK
        string nom
        uuid source_id FK
        string cle_source
    }
    PROJET {
        uuid id PK
        uuid client_id FK
        string code
        string nom
        string type "forfait, regie"
        uuid chef_projet_id FK
        numeric montant_contrat
        numeric budget_jours_revise
        numeric cout_prevu
        numeric achats
        date debut
        date fin_prevue
    }
    LOT {
        uuid id PK
        uuid projet_id FK
        string libelle
        numeric budget_jours
    }
    JALON {
        uuid id PK
        uuid projet_id FK
        string libelle
        date date_prevue
        date date_precedente
    }
    RESTE_A_FAIRE {
        uuid id PK
        uuid lot_id FK
        string profil_code "optionnel"
        numeric jours
        string commentaire
        string saisi_par
        timestamptz saisi_le
    }
    ECHEANCE {
        uuid id PK
        uuid projet_id FK
        date date_prevue
        numeric montant
        string statut "prevue, a_facturer, facturee, encaissee"
        date facturee_le
        date encaissee_le
    }
    COLLABORATEUR {
        uuid id PK
        string code "pseudonyme stable"
        string nom_affiche
        uuid profil_id FK
        boolean facturable
        numeric capacite_hebdo_jours
    }
    PROFIL {
        uuid id PK
        string code
        string libelle
    }
    COUT_PROFIL {
        uuid id PK
        uuid profil_id FK
        numeric cout_journalier
        date valable_du
    }
    AFFECTATION {
        uuid id PK
        uuid collaborateur_id FK
        uuid projet_id FK
        date semaine
        numeric jours
        string nature "ferme, provisoire"
    }
    TEMPS {
        uuid id PK
        uuid collaborateur_id FK
        uuid projet_id FK
        uuid lot_id FK
        date jour
        numeric jours
        boolean facturable
    }
    ABSENCE {
        uuid id PK
        uuid collaborateur_id FK
        date jour
        numeric jours "aucun motif stocke"
    }
    POINT_HEBDO {
        uuid id PK
        uuid projet_id FK
        date semaine
        string statut_global "vert, orange, rouge"
        string justification
        int confiance_jalon "1 a 5"
        string synthese
        string saisi_par
        timestamptz saisi_le
    }
    COTATION {
        uuid id PK
        uuid point_hebdo_id FK
        string axe "delais, perimetre_qualite, budget, relation_client"
        string valeur
        string tendance
    }
    NOTE {
        uuid id PK
        uuid projet_id FK
        string type "note, decision, action, risque"
        text contenu
        tsvector recherche
        string saisi_par
        timestamptz saisi_le
    }
    ARBITRAGE {
        uuid id PK
        uuid projet_id FK
        text cause
        jsonb options
        date echeance
        string statut "ouvert, tranche"
        text reponse
        string demande_par
        string tranche_par
    }
    ALERTE {
        uuid id PK
        uuid projet_id FK
        string regle
        string gravite "orange, rouge"
        numeric valeur
        numeric seuil
        timestamptz ouverte_le
        timestamptz close_le
    }
    SEUIL {
        uuid id PK
        string regle
        numeric orange
        numeric rouge
        string saisi_par
        timestamptz saisi_le
    }
    SOURCE {
        uuid id PK
        string code "csv_everwin, csv_float, float_api"
        string libelle
    }
    IMPORT {
        uuid id PK
        uuid source_id FK
        string empreinte "sha256 du lot"
        string statut "recu, valide, applique, rejete"
        int lignes
        timestamptz recu_le
        timestamptz applique_le
    }
    ANOMALIE {
        uuid id PK
        uuid import_id FK
        int ligne
        string type "identifiant_inconnu, format, valeur"
        string message
        boolean resolue
    }
    CORRESPONDANCE {
        uuid id PK
        uuid source_id FK
        string type_objet "personne, client, projet"
        string cle_source
        uuid cible_id
    }
    FAIT_QUOTIDIEN_PROJET {
        uuid projet_id PK
        date jour PK
        numeric consomme_jours
        numeric raf_jours
        numeric consomme_cout
        numeric ca_produit
        numeric facture
        string statut_calcule
    }
    FAIT_QUOTIDIEN_PERSONNE {
        uuid collaborateur_id PK
        date jour PK
        numeric jours_ouvres
        numeric jours_facturables
        numeric jours_conges
        numeric jours_affectes_fermes
        numeric jours_affectes_provisoires
    }
    PREFERENCE_UTILISATEUR {
        string profil_id PK
        string theme "clair, sombre"
        string theme_graphiques
    }

    CLIENT ||--o{ PROJET : commande
    PROJET ||--o{ LOT : contient
    PROJET ||--o{ JALON : planifie
    LOT ||--o{ RESTE_A_FAIRE : historise
    PROJET ||--o{ ECHEANCE : facture
    PROFIL ||--o{ COLLABORATEUR : qualifie
    PROFIL ||--o{ COUT_PROFIL : valorise
    COLLABORATEUR ||--o{ AFFECTATION : "est affecte"
    PROJET ||--o{ AFFECTATION : mobilise
    COLLABORATEUR ||--o{ TEMPS : declare
    PROJET ||--o{ TEMPS : consomme
    LOT ||--o{ TEMPS : impute
    COLLABORATEUR ||--o{ ABSENCE : pose
    PROJET ||--o{ POINT_HEBDO : suivi
    POINT_HEBDO ||--|{ COTATION : comprend
    PROJET ||--o{ NOTE : documente
    PROJET ||--o{ ARBITRAGE : demande
    PROJET ||--o{ ALERTE : declenche
    SOURCE ||--o{ IMPORT : alimente
    IMPORT ||--o{ ANOMALIE : signale
    SOURCE ||--o{ CORRESPONDANCE : relie
    PROJET ||--o{ FAIT_QUOTIDIEN_PROJET : agrege
    COLLABORATEUR ||--o{ FAIT_QUOTIDIEN_PERSONNE : agrege
```

## Contraintes et index

| Table | Contrainte / index | Raison |
|-------|--------------------|--------|
| `temps`, `affectation`, `echeance`, `absence`, `client`, `projet`, `collaborateur` | `UNIQUE (source_id, cle_source)` | import rejouable sans doublon (FR-021) |
| `import` | `UNIQUE (source_id, empreinte)` | un lot identique n'est appliqué qu'une fois |
| `correspondance` | `UNIQUE (source_id, type_objet, cle_source)` | une clé source → une cible (FR-020) |
| `point_hebdo` | `UNIQUE (projet_id, semaine)` | un point par projet et par semaine |
| `cotation` | `UNIQUE (point_hebdo_id, axe)` | une cotation par axe |
| `reste_a_faire` | index `(lot_id, saisi_le DESC)` | dernière valeur en lecture rapide |
| `temps` | index `(projet_id, jour)`, `(collaborateur_id, jour)` | recalcul des faits |
| `affectation` | index `(projet_id, semaine)`, `(collaborateur_id, semaine)` | staffing 8 semaines (FR-006, FR-017) |
| `alerte` | index partiel `(projet_id) WHERE close_le IS NULL` | alertes ouvertes de l'accueil |
| `note` | index GIN sur `recherche` | recherche plein texte (FR-010) |
| `fait_quotidien_*` | clé primaire composée, index `(jour)` | tendances, accueil < 2 s |
| `arbitrage` | `CHECK (cause <> '' AND echeance IS NOT NULL AND jsonb_array_length(options) >= 2)` | arbitrage complet (FR-011), en plus de l'invariant de domaine |
| `point_hebdo` | `CHECK (confiance_jalon BETWEEN 1 AND 5)` | FR-009 |

## Validation du modèle

- **Entités couvertes** : toutes les FR P0 et P1 ont leurs données (voir correspondance de la tech-spec § 1.5).
- **Volume** : 50 personnes × 260 jours × 5 ans ≈ 65 000 lignes de `fait_quotidien_personne` ; 100 projets × 1 825 jours
  ≈ 182 500 lignes de `fait_quotidien_projet` : une instance PostgreSQL suffit, sans partitionnement.
- **Données sensibles** : le coût n'existe qu'au niveau du profil (`cout_profil`), jamais par personne ; aucun motif
  d'absence n'est stocké (FR-017) ; `nom_affiche` est remplacé par `code` avant tout envoi à l'IA.
- **Reportées au lot 1** : avenant, contrat, affaire, risque structuré, mois clos, compétences et données RH.

## Écarts de mise en œuvre (US-002)

- `projet.chef_projet_code` (code du profil Utilisateur) remplace `chef_projet_id` : pas de clé étrangère, un import peut citer un chef de projet sans profil.
- `import.type_objet` ajouté (un fichier = un type) ; `import.empreinte` et `UNIQUE (source_id, empreinte)` arrivent avec US-005 ; `anomalie.type` ne porte pas encore `identifiant_inconnu` (US-004).
- `lot` porte `source_id` et `cle_source` (unique) pour que `temps` puisse le référencer ; `projet` et `collaborateur` ne gardent que les colonnes importées par le format commun.
- Les clés étrangères entre modules (`*.source_id`, `temps.projet_id`, `temps.lot_id`) sont créées par la migration, pas par le mapping ORM (Deptrac interdit Domain → Domain).
