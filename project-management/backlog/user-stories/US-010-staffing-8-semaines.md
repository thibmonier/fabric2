# US-010: Staffing prévu à 8 semaines par personne et par profil

## Métadonnées
- **ID**: US-010
- **EPIC**: EPIC-002
- **Sprint**: sprint-4-suivi_hebdo
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-29

## Traçabilité
- **Implements**: FR-006
- **Dépend de**: US-002
- **Bloque**: US-019
- **Spec Technique**: tech-spec § 5.2 (Staffing8Semaines) ; architecture/erd.md (affectation)

## User Story

**En tant que** chef de projet (P-001),
**je veux** voir le staffing à venir sur 8 semaines,
**afin** de repérer un trou.

## Conversation

- Faut-il comparer le staffing au RAF du lot ?
- Les affectations viennent-elles d'un CSV Float au prototype ?

## Critères d'Acceptation

### CA-1 (nominal) : Staffing par semaine
```gherkin
GIVEN des affectations importées sur 8 semaines
WHEN la fiche s'affiche
THEN je vois par semaine les jours par personne et par profil
```

### CA-2 (alternatif) : Ferme et provisoire
```gherkin
GIVEN des affectations fermes et provisoires
WHEN la fiche s'affiche
THEN elles sont distinguées par un libellé, pas seulement par une couleur
```

### CA-3 (alternatif) : Semaine vide
```gherkin
GIVEN une semaine sans affectation
WHEN la fiche s'affiche
THEN la semaine est signalée « aucune affectation »
```

### CA-4 (erreur) : Affectation hors projet
```gherkin
GIVEN une affectation vers un projet inconnu
WHEN elle est importée
THEN elle devient une anomalie « identifiant_inconnu »
```

### CA-5 (erreur) : Absences
```gherkin
GIVEN une personne absente une semaine
WHEN la fiche s'affiche
THEN l'absence est indiquée sans aucun motif
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | FicheProjet > Staffing8Semaines (tableau accessible) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/projets/{id}/staffing?semaines=8 ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | affectation (nature ferme/provisoire), absence (sans motif) ; migration versionnée et réversible |

## Notes techniques

Import CSV d'affectations via le format commun (US-002).

## Réponses aux questions ouvertes (défauts du sprint 4, à confirmer par le PO)

- **Comparaison au reste à faire du lot ?** Non : seuls les jours affectés sont connus, aucun besoin n'est calculé.
- **Source des affectations ?** Import CSV au format commun : types `affectations` (jours par semaine, `ferme` ou `provisoire`, semaine désignée par son lundi) et `absences` (jours seulement), `docs/format-commun.md`.
- **Absences** : table sans colonne de motif ; seules les absences des personnes affectées au projet apparaissent, en jours, avec le libellé « absence ».
- **Fenêtre** : 8 semaines à partir du lundi de la semaine courante (fuseau Europe/Paris, horloge injectée) ; `semaines` de 1 à 12 dans l'API (422 au-delà).

## Écarts admis avec la maquette

Maquette : `design/maquettes/staffing-projet.html` et `-sombre`. Le bloc est un panneau de la fiche projet (carte « Staffing sur 8 semaines »), pas une page.

- Sans besoin ni comparaison au RAF : les cartes « Besoin non couvert », « Besoin à couvrir » et « Affecté », le graphique « Il manque N jours », le bloc « Calcul du besoin non couvert » et le tableau « manque / couvert » par profil ne sont pas livrés. Le tableau par profil ne donne que les jours fermes et provisoires.
- Graphique en barres : remplacé par les tableaux de données (le graphique relève de US-022).
- Cartes KPI « Absences de l'équipe » : non livrée ; les absences sont dans les cases du tableau par personne.
- Le provisoire est dit en toutes lettres (« 4 j provisoire », trait pointillé) ; la maquette abrège « prov. ». Les absences sont dites « 5 j absence », sans motif.
- Personne : le nom affiché est le pseudonyme de l'import (aucun nom réel, NFR-012) ; le profil est en sous-ligne.
- Semaine vide : « Aucune affectation » dans la case (par personne) et dans la ligne « Total du projet » (par semaine).
- Absence d'une personne non affectée au projet : non affichée (la maquette liste les dix personnes du projet).
- Fil d'Ariane, titre de page et lien « Retour à la fiche projet » : sans objet, le bloc est dans la fiche.
- Le graphique de la rangée « Atterrissage / Staffing » : la carte « Staffing sur 8 semaines » porte désormais les tableaux, l'atterrissage reste en état vide (US-022).

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| TASK-145 | [DOC] | Écarts admis du staffing | 0,5h |
| TASK-146 | [DB] | Tables affectation et absence | 1,5h |
| TASK-147 | [BE] | Lecture du staffing sur 8 semaines | 2h |
| TASK-148 | [BE] | Import des affectations et absences | 2h |
| TASK-149 | [BE] | API du staffing | 1,5h |
| TASK-150 | [FE-WEB] | Bloc Staffing sur la fiche projet | 2,5h |
| TASK-151 | [TEST] | Behat staffing, parité et revue DoD | 2h |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

7/7 tasks complétées (100%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [ ] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [ ] Tests unitaires passent
- [ ] Tests d'intégration passent (dont droits écran et API)
- [ ] Documentation mise à jour (OpenAPI exporté)
