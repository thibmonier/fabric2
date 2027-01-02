# ADR-015 — Import de l'export CSV « people » de Float à la place de l'API

- **Statut** : Accepté (réponses par défaut retenues par le PO pour le sprint 9 ; relecture sur un export réel fourni par le PO, hors dépôt)
- **Date** : 2027-01-02
- **Références** : US-067, TASK-508, TASK-510 à TASK-513, ADR-004 (format commun), ADR-010 (connecteur Float), ADR-011 (connecteurs externes), US-004 (correspondances), FR-020, FR-021, FR-022, FR-031, FR-032

## Contexte

Le PO ne peut pas obtenir de jeton pour l'API Float (ADR-010), mais peut exporter régulièrement le planning « people » en CSV. Le port `SourceAdapter`, le format commun
(ADR-004) et les correspondances (US-004) existent : un adaptateur de plus suffit, `ImporterLotHandler` reste le même.

## Format constaté

Aucun export réel n'est lu ni versionné : le format vient de la description du PO, les fixtures sont fictives (`fixtures/float-people/`).

- Préambule : l'organisation, la date d'export (`02 Jan 2027 10:21 AM`, anglais, heure de Paris), une ligne vide, « No filters », puis une ligne vide. L'analyseur ne dépend pas de la position : il lit la première ligne non vide comme organisation et la première date reconnue comme date d'export, jusqu'à l'en-tête (10 lignes de préambule au plus).
- En-tête : `Name,Role,Department,Task,Project,Client,Time off,Notes,` suivi d'au plus 12 colonnes de semaines `28 Dec 2026`. Une semaine commence le lundi de sa colonne ; une date qui n'est pas un lundi rejette le fichier.
- Par personne : une ligne par affectation (Project et Client renseignés, heures par semaine) ou par absence (Time off renseigné), puis `SCHEDULED`, `CAPACITY` et une ligne vide. Le nom de la personne est hérité par les lignes suivantes tant qu'il est vide. Virgule, BOM UTF-8 possible.

## Décision

| Point | Règle |
|-------|-------|
| Source | code `float-people` (« Float (export CSV) »), semée par migration ; un fichier, une source. |
| Unité | 8 h = 1 jour (40 h = 5 j), arrondi à 2 décimales. |
| Nature | tout est `ferme` : le CSV ne distingue pas le provisoire. |
| Colonne Task | ignorée ; les lignes d'un même projet sur une même semaine sont additionnées. |
| Absences | tout « Time off » (« Absence », « SIRH ») devient des jours d'absence ; Notes n'est ni lue, ni stockée, ni journalisée (FR-017). |
| SCHEDULED | pas importée : comparée, semaine par semaine, à la somme des heures lues pour la personne (affectations et absences). Un écart crée l'anomalie `total_incoherent` pour cette personne et cette semaine, sans bloquer les autres. |
| CAPACITY | reconnue et ignorée (la capacité vient de la fiche collaborateur). |
| Identifiants | le CSV ne porte que des noms : collaborateur = `Name`, projet = `Client / Project`. Ce sont les clés de la source `float-people`, reliées aux objets internes par l'écran Correspondances ; un nom inconnu devient l'anomalie `identifiant_inconnu`, jamais un objet créé (FR-020). |
| Deux types | un export alimente les affectations **et** les absences ; un import ne porte qu'un type (ADR-004). Le même fichier se dépose donc deux fois (type `affectations`, puis `absences`) ; l'empreinte du lot inclut le type pour que les deux dépôts coexistent. |
| Rejeu | `cle_source` = empreinte SHA-256 de `nom | projet | lundi` (affectations) ou `nom | lundi` (absences) : un export rejoué ne crée aucun doublon et ne réécrit que ce qui change (FR-021). Le dépôt d'un fichier identique retrouve son import (`deja_applique`). |
| Fraîcheur | la date d'export du préambule (pas la date de dépôt) est mémorisée (`import.donnees_au`) et sert de fraîcheur de la source (FR-031). |
| Fichier non conforme | refusé avant toute écriture : 10 Mo au plus, 200 000 lignes au plus, UTF-8, en-tête attendu ; le message nomme la première ligne fautive sans reproduire son contenu ; aucun nom de personne dans les journaux. |
| Sécurité | lecture en flux (mémoire bornée), aucune formule interprétée (les cellules restent du texte), fichier supprimé après import. |

## Amendements

- **ADR-010** : l'API Float reste disponible derrière `FLOAT_ACTIF` (désactivée, aucun jeton) ; l'essai réel (US-043, TASK-344) est remplacé par cet import. En l'absence de jeton, l'import quotidien de 06:00 n'est plus lancé hors dev, test et demo (au lieu d'un rejet journalisé chaque jour).
- **ADR-011** : le Scheduler ne porte plus d'import de fichier ; le dépôt est manuel, régulier, par l'administrateur.

## Alternatives écartées

- **API Float avec jeton** : impossible à obtenir ; conservée derrière `FLOAT_ACTIF`.
- **Saisie manuelle des affectations** : contraire à FR-022 (pas de ressaisie).
- **Un nouveau type d'objet « planning »** : toucherait le format commun, les écrivains et les écrans ; le double dépôt reste dans les types existants.

## Conséquences

- L'écran Imports (TASK-514) propose le dépôt en deux temps ou enchaîne lui-même les deux types ; tant qu'un import de la source est en cours, le second dépôt répond 409.
- Deux collaborateurs homonymes dans Float se confondent ; les projets de même nom chez un même client aussi (limite du CSV, `shortcut:` dans l'adaptateur).
- Le format réel peut différer de la description (libellé de la ligne de date, position de SCHEDULED) : la relecture sur un vrai export reste à faire par le PO.
