# US-011: Point hebdomadaire prérempli par les données importées

## Métadonnées
- **ID**: US-011
- **EPIC**: EPIC-003
- **Sprint**: sprint-4-suivi_hebdo
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-007
- **Dépend de**: US-006
- **Bloque**: US-012, US-013, US-025
- **Spec Technique**: tech-spec § 5.2 (PointHebdo), § 6.3 ; architecture/erd.md (point_hebdo)

## User Story

**En tant que** chef de projet (P-001),
**je veux** un point hebdomadaire prérempli,
**afin** d'y passer moins de 10 minutes.

## Conversation

- Quels champs reprendre de la semaine précédente : cotations, confiance, commentaires ?
- Le point est-il modifiable après enregistrement dans la semaine ?

## Critères d'Acceptation

### CA-1 (nominal) : Préremplissage
```gherkin
GIVEN un point de la semaine précédente
WHEN j'ouvre le nouveau point
THEN les valeurs précédentes et les chiffres importés (consommé, RAF, atterrissage) sont repris
```

### CA-2 (alternatif) : Premier point
```gherkin
GIVEN aucun point précédent
WHEN j'ouvre le point
THEN seuls les chiffres importés sont préremplis
```

### CA-3 (alternatif) : Mobile
```gherkin
GIVEN un écran de 375 px de large
WHEN je remplis le point
THEN tous les champs sont utilisables sans défilement horizontal
```

### CA-4 (erreur) : Doublon de semaine
```gherkin
GIVEN un point déjà enregistré pour la semaine
WHEN j'en crée un second
THEN la création est refusée et le point existant est proposé
```

### CA-5 (erreur) : Projet d'un autre CP
```gherkin
GIVEN le profil CP
WHEN il ouvre le point d'un projet qui n'est pas le sien
THEN la réponse est 403 à l'écran et dans l'API
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | PointHebdo (Live Component, responsive) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/projets/{id}/points-hebdo/nouveau, POST /api/v1/projets/{id}/points-hebdo ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | point_hebdo UNIQUE (projet_id, semaine) ; migration versionnée et réversible |

## Notes techniques

Mesurer le temps de remplissage en démonstration (KPI du PRD).

## Réponses par défaut appliquées (sprint 4, à confirmer par le PO)

- Reprise de la note (synthèse) de la semaine précédente et des chiffres importés du jour ; cotations et confiance s'y ajoutent avec US-012 et US-013.
- « Modifiable jusqu'à la semaine suivante » : **non livré** en phase API (aucune tâche du sprint ne porte la modification) ; un second enregistrement de la même semaine est refusé (409) et le point existant est proposé.
- La semaine du point est le lundi de la semaine courante (Europe/Paris), fixée côté serveur ; le client ne la choisit pas.

## Phase API (livrée)

`GET /api/v1/projets/{id}/points-hebdo/nouveau`, `GET` et `POST /api/v1/projets/{id}/points-hebdo` ; table `point_hebdo` (accès DBAL, hors du modèle ORM comme `cout_profil`) ; les écrans (PointHebdo, mobile, CA-3) restent à faire une fois la maquette sombre et mobile validée.

## Écarts admis avec la maquette (écran, sprint 4)

Référence : `point-hebdomadaire-sombre` et `point-hebdomadaire-mobile` (font foi), `point-hebdomadaire` (clair).

- **Reste à faire** : le tableau existant `SaisieResteAFaire` (un bouton « Enregistrer » par lot) est réutilisé à la place des champs en ligne de la maquette ; la ligne « la semaine dernière » par lot n'y figure pas (la dernière saisie et son auteur y sont). Dérive en % absente de la phrase de total (atterrissage et reste à faire seulement).
- **Brouillon** : « Garder en brouillon » et « brouillon enregistré à… » ne sont pas livrés (aucune persistance de brouillon dans les tâches du sprint) ; seule l'action « Publier le point » existe.
- **Synthèse IA (section 5)** : hors périmètre de US-011 ; le champ « Note pour le directeur de projet » (section 4) est l'unique texte libre et alimente `synthese`.
- **Bloc « Importé cette semaine »** : consommé, reste à faire et atterrissage sont réels ; staffing prévu, facturé et actions échues affichent « Non alimenté » (données des stories suivantes), jamais un chiffre inventé.
- **Tendance par axe** : la maquette n'a pas de champ de saisie de la tendance (elle n'affiche que celle de la semaine précédente) ; une liste « Tendance » (en hausse, stable, en baisse) est ajoutée sous chaque axe, car la tendance est saisie (réponse par défaut de US-012).
- **Date du jalon** : champ `type="date"` natif (format du navigateur) au lieu du texte `05/02/2027`.
- **Menu** : pas d'entrée « Point hebdomadaire » dans la barre latérale (le point est propre à un projet) ; l'accès est l'action « Remplir le point hebdomadaire » de la fiche projet, active pour le seul chef de projet du projet.
- **Titre** : « semaine N » est le numéro de semaine ISO ; la marque reste « Pilotage / Projets et activité ».
- **Modification d'un point** : non livrée ; le point existant est proposé en lecture seule.
- **Vérification visuelle** : HTML et CSS comparés à la maquette ; l'écran n'a pas été comparé côte à côte dans un navigateur, ni vérifié par axe-core ni à 375 px réels (styles : une colonne sous 480 px, aucun défilement horizontal prévu par `flex-wrap` et `min-width: 0`).
- **Mesure du temps de remplissage** (KPI < 10 min) : non mesurée, à faire en démonstration.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 3` | - |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

0/0 tasks complétées (0%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [ ] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [ ] Tests unitaires passent
- [ ] Tests d'intégration passent (dont droits écran et API)
- [ ] Documentation mise à jour (OpenAPI exporté)
