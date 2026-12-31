# Format commun d'import (version 1)

Référence : [ADR-004](adr/ADR-004-format-commun-connecteurs.md), US-002. Toute source (export CSV, plus tard API) est ramenée à ce format
avant d'être validée et écrite. Données fictives uniquement dans le dépôt.

## Règles du fichier CSV

| Règle | Valeur |
|-------|--------|
| Encodage | UTF-8 (un BOM est toléré) |
| Séparateur | `;` seulement (pas la virgule) ; guillemets `"` pour une cellule qui contient `;` |
| Décimales | point (`0.5`), deux décimales au plus |
| Dates | `AAAA-MM-JJ` |
| Booléens | `oui` ou `non` |
| Taille | 10 Mo au plus |
| Contenu | **un seul type d'objets par fichier** ; la première ligne contient les en-têtes |
| Colonnes | l'ordre est libre ; une colonne en plus est ignorée ; une colonne attendue absente rejette le fichier (422) |
| `cle_source` | obligatoire sur chaque ligne : l'identifiant de l'objet dans l'outil d'origine, unique par source |

Une ligne dont une valeur est invalide n'arrête pas l'import : elle est écartée et devient une **anomalie** (type `format` :
valeur absente ou mal écrite ; type `valeur` : valeur hors limites, par exemple des jours négatifs ; type `identifiant_inconnu` : référence à un objet inconnu, voir plus bas). Les autres lignes sont appliquées.

Les objets sont écrits par **upsert sur (source, `cle_source`)** : redéposer une ligne met l'objet à jour sans le dupliquer.
Les colonnes qui désignent un autre objet (`client`, `projet`, `collaborateur`, `lot`) contiennent la `cle_source` de cet objet
**dans la même source** : importez donc dans l'ordre clients, collaborateurs, projets, lots, temps (les coûts par profil sont indépendants ; les échéances ne demandent que les projets ; affectations et absences demandent collaborateurs et projets). Une référence introuvable
(ni dans la source, ni parmi les correspondances saisies) donne une anomalie de type `identifiant_inconnu` : la ligne n'est pas appliquée.

## Rejeu, doublons et concurrence (US-005)

- **Rejeu à l'identique** : redéposer le même fichier (même empreinte SHA-256, même source) retrouve l'import existant. Appliqué sans anomalie ouverte, il passe au statut `deja_applique` (« Déjà appliqué ») et rien n'est écrit ; sinon il est retraité.
- **Lot corrigé** : un fichier différent crée un nouvel import ; l'upsert sur (source, `cle_source`) ne réécrit que les lignes dont une valeur a changé. Les lignes absentes du nouveau lot ne sont pas supprimées.
- **Concurrence** : un second dépôt pour une source dont un import est `recu` ou `valide` est refusé (`409`, RFC 9457).
- **Tout ou rien** : le lot s'écrit en une transaction ; une erreur de base de données ou un fichier illisible en cours de route annule tout, l'import passe `rejete` sans ligne partielle (le fichier reste pour le rejeu en cas d'erreur de base).

## Correspondances et rejeu (US-004)

Quand une clé n'existe pas dans la source (par exemple un code collaborateur propre à un autre outil), l'administrateur la **relie**
à l'objet de l'application : écran **Correspondances** (ou depuis le suivi de l'import) ou `PUT /api/v1/correspondances`
(`source`, `type`, `cleSource`, `idInterne`). Une correspondance est unique par (source, type, clé) ; l'identifiant interne doit exister
(sinon `422`). Elle sert à tous les imports suivants de la même source.

Tant qu'un import a des anomalies ouvertes, son fichier est conservé : le bouton **Rejouer** du suivi le retraite. Les lignes reliées
sont ajoutées, les autres ne sont pas dupliquées, et l'anomalie corrigée passe « résolue » (elle reste dans l'historique).
`GET /api/v1/imports/{id}/anomalies` liste les anomalies, avec le type d'objet et la clé à relier.

## Dépôt

- Écran : menu **Imports** (administrateur) ; API : `POST /api/v1/imports` en `multipart/form-data` avec `source` (code de la source,
  ex. `csv_everwin`), `type` (`clients`, `collaborateurs`, `projets`, `lots`, `temps`, `couts_profil`, `echeances`, `affectations`, `absences`) et `fichier`. Réponse `202` puis suivi par
  `GET /api/v1/imports/{id}` (statut `recu`, `valide`, `applique` ou `rejete`, nombre de lignes, anomalies).
- Fichier invalide (en-têtes manquants, plus de 10 Mo, pas un CSV, source ou type inconnus) : `422` au format RFC 9457, rien n'est écrit.

## Source Float (US-024)

La source `float_api` n'a pas de fichier : l'API Float est lue en GET seulement et chaque allocation devient des lignes `affectations`
(une par semaine, `cle_source` = `<allocation_id>-<lundi>`) ; mappage et hypothèses dans [ADR-010](adr/ADR-010-connecteur-float.md).
`POST /api/v1/imports/float` (administrateur, sans corps) lance l'import, puis `GET /api/v1/imports/{id}` le suit.

## Exemples, un par type

Le jeu fictif complet est dans [`fixtures/csv/`](../fixtures/csv/) (à importer dans l'ordre des préfixes). Ses dates sont des jetons relatifs à la semaine de chargement : `{S0}` est le lundi de la semaine courante, `{S-3}` celui trois semaines avant, `{S0+4}` le vendredi ; `JeuFictifFixtures` les résout avant l'import (les fichiers déposés par un import réel contiennent toujours des dates `AAAA-MM-JJ`).

### clients

```csv
cle_source;nom
K01;Client Alpha
```

### collaborateurs

`code` est un pseudonyme stable : aucun nom réel ni coût individuel. `profil` (facultatif, colonne ajoutée par US-008) rattache la personne au coût journalier de son profil (voir `couts_profil`) ; sans profil, ses temps ne sont pas valorisés.

```csv
cle_source;code;nom_affiche;facturable;capacite_hebdo_jours;profil
C001;COL001;Collaborateur 001;oui;5;dev
```

### projets

`client` : `cle_source` du client. `type` : `forfait` ou `regie`. `montant_contrat`, `debut` et `fin_prevue` sont facultatifs. `cout_prevu` et `achats` (euros, facultatifs, colonnes ajoutées par US-008) alimentent la marge vendue et la marge à terminaison ; des achats absents valent 0. Un fichier sans ces deux colonnes reste accepté.

```csv
cle_source;code;nom;client;type;chef_projet;montant_contrat;debut;fin_prevue;cout_prevu;achats
P002;PRJ-002;Migration vers le cloud;K02;forfait;camille-cp;68000;2026-01-26;2026-07-13;48960;
```

**`chef_projet` est le code du profil Utilisateur** du chef de projet (ex. `camille-cp`, `alex-cp`). Il est stocké dans
`projet.chef_projet_code` ; la liste des projets d'un chef de projet (US-003) filtre sur `projet.chef_projet_code = utilisateur.code`.
Pas de clé étrangère : un import peut citer un chef de projet qui n'a pas (encore) de profil.

### lots

`projet` : `cle_source` du projet. `budget_jours` est facultatif.

```csv
cle_source;projet;libelle;budget_jours
L002-1;P002;Cadrage;15
```

### temps

`collaborateur`, `projet` : `cle_source` des objets. `lot` est facultatif (`cle_source` du lot). `jours` : 0 à 99999.99.

```csv
cle_source;collaborateur;projet;lot;jour;jours;facturable
T0001;C001;P001;L001-1;2026-01-05;0.5;oui
```

### couts_profil

Type ajouté par US-008. Coût journalier d'un **profil** (jamais d'une personne) à partir d'une date : le tarif appliqué à un temps est celui du profil
de la personne en vigueur le jour travaillé (dernier `valable_du` ≤ jour). `cout_journalier` : montant en euros avec un point (négatif refusé), `valable_du` : `AAAA-MM-JJ`.
Un profil a un seul tarif par date de début. Si un temps n'a pas de tarif, le coût du consommé du projet est « non calculable » (jamais un coût partiel).
Ce type n'est pas une référence : il ne reçoit pas de correspondance de clés.

```csv
cle_source;profil;cout_journalier;valable_du
CP01;dev;480;2026-01-01
```

### echeances

Type ajouté par US-009. Une échéance de facturation d'un projet. `projet` : `cle_source` du projet. `statut` : `prevue`, `a_facturer`, `facturee` ou `encaissee`.
`montant` : euros avec un point, négatif refusé. `date_facturation` : `AAAA-MM-JJ`, **obligatoire** pour une échéance `facturee` ou `encaissee`
(sinon la ligne devient une anomalie de type `valeur` et n'est pas appliquée) ; la base refuse aussi cette incohérence. Redéposer une ligne met l'échéance à jour sans la dupliquer (upsert sur `cle_source`).
Une échéance dépassée et non facturée déclenche l'alerte « échéance non facturée » : à surveiller à 5 jours de retard, critique à 15 (table `seuil`).

Cibles des chiffres de la BU (US-020, ADR-009), lignes de la même table `seuil` (niveau `cible`, la plus récente déjà valide s'applique) : `tace_cible` (85, `pct`), `ca_produit_min` (240000, `eur`) et `ca_produit_max` (320000, `eur`). Une nouvelle ligne datée les remplace sans déploiement ; sans ligne, le chiffre n'a pas de cible. Aucune colonne ajoutée au format d'import : les chiffres se calculent sur `temps`, `affectation`, `absence`, `echeance`, `lot`, `projet`, `cout_profil` et `fait_quotidien_projet`.

```csv
cle_source;projet;libelle;date_prevue;montant;statut;date_facturation
E002-1;P002;Commande;2026-02-02;20400;encaissee;2026-02-03
```

### affectations

Type ajouté par US-010 : jours prévus d'une personne sur un projet pour une semaine. `collaborateur`, `projet` : `cle_source` des objets. `semaine` : le **lundi** de la semaine
(`AAAA-MM-JJ`, un autre jour est une anomalie de type `valeur`). `jours` : 0 à 99999.99. `nature` : `ferme` (confirmé) ou `provisoire` (à confirmer). Un projet inconnu donne une anomalie `identifiant_inconnu`. Redéposer une ligne met l'affectation à jour sans la dupliquer.

```csv
cle_source;collaborateur;projet;semaine;jours;nature
A001;C001;P003;2026-12-28;5;ferme
```

### absences

Type ajouté par US-010 : jours d'absence d'une personne sur une semaine, **sans motif** (aucune colonne de motif n'existe, une colonne en plus est ignorée et jamais stockée).
`collaborateur` : `cle_source` de la personne ; `semaine` : le lundi ; `jours` : 0 à 99999.99. La fiche d'un projet n'indique l'absence que des personnes affectées à ce projet.

```csv
cle_source;collaborateur;semaine;jours
B001;C001;2027-01-11;5
```

## Évolutions prévues (hors US-002)

Correspondance des identifiants entre sources et anomalie `identifiant_inconnu` (US-004), empreinte du lot et rejeu sans doublon (US-005).
