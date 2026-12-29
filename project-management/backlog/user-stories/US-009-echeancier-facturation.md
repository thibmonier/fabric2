# US-009: Échéancier et alerte de facturation

## Métadonnées
- **ID**: US-009
- **EPIC**: EPIC-002
- **Sprint**: sprint-4-suivi_hebdo
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-29

## Traçabilité
- **Implements**: FR-005
- **Dépend de**: US-003
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 1.5 (Finance + Alertes) ; architecture/erd.md (echeance)

## User Story

**En tant que** chef de projet (P-001),
**je veux** suivre l'échéancier prévu, à facturer, facturé et encaissé,
**afin** de facturer à temps.

## Conversation

- Les échéances sont-elles importées (Everwin) ou saisies au prototype ?
- L'alerte est-elle visible avant le moteur d'alertes du sprint 4 ?

## Critères d'Acceptation

### CA-1 (nominal) : Échéancier affiché
```gherkin
GIVEN un projet avec 4 échéances importées
WHEN j'ouvre l'échéancier
THEN je vois pour chacune la date, le montant et le statut prévu, à facturer, facturé ou encaissé
```

### CA-2 (alternatif) : Orange à 5 jours
```gherkin
GIVEN une échéance dépassée de 6 jours non facturée
WHEN le statut est recalculé
THEN une alerte orange « échéance non facturée » est créée
```

### CA-3 (alternatif) : Rouge à 15 jours
```gherkin
GIVEN une échéance dépassée de 16 jours non facturée
WHEN le statut est recalculé
THEN l'alerte passe rouge
```

### CA-4 (erreur) : Échéance facturée
```gherkin
GIVEN une échéance dépassée mais facturée
WHEN le statut est recalculé
THEN aucune alerte n'est créée et une alerte existante est close
```

### CA-5 (erreur) : Import d'échéance incohérent
```gherkin
GIVEN une échéance encaissée sans date de facturation
WHEN elle est importée
THEN la ligne devient une anomalie et n'est pas appliquée
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | FicheProjet > Echeancier ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/projets/{id}/echeances ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | echeance, alerte, seuil ; migration versionnée et réversible |

## Notes techniques

Règle EcheanceNonFacturee (seuils 5 et 15 jours, CDC §10) ; Horloge injectée pour les tests.

## Réponses aux questions ouvertes (défauts du sprint 4, à confirmer par le PO)

- **Échéances importées ou saisies ?** Importées au format commun (type `echeances`, `docs/format-commun.md`), aucune saisie au prototype.
- **Alerte visible avant le moteur d'alertes ?** Oui : elle s'affiche sur la fiche projet (bandeau `role="alert"`) et dans `GET /api/v1/projets/{id}/echeances`. Les alertes sont enregistrées (table `alerte`) et recalculées à chaque lecture de l'échéancier, sans planificateur : le moteur d'alertes du sprint 5 les reprendra.
- **Seuils** : retard de 5 jours ou plus = à surveiller (orange), 15 jours ou plus = critique (rouge) ; valeurs en table `seuil`, jamais en dur. Facturée ou encaissée : aucune alerte, l'alerte ouverte est close.
- **Date de facturation** : exigée pour `facturee` comme pour `encaissee` (une facture sans date n'est pas exploitable) ; la base le garantit par une contrainte CHECK.
- **Masquage (US-008)** : quand la marge à terminaison du projet est masquée, aucun montant n'est affiché ni renvoyé par l'API (`raisonMasquage` dit pourquoi) ; dates, statuts et alerte restent visibles.

## Écarts admis avec la maquette

Maquette : `design/maquettes/echeancier-projet.html` et `-sombre`. Le bloc est un panneau de la fiche projet, pas une page.

- Bloc dans la rangée « Échéancier / Notes et décisions » de la fiche, sans fil d'Ariane ni titre de page propres ; la page « index des échéanciers » (écran `/echeancier`) n'est pas livrée.
- Cartes KPI « Montant du contrat », « CA produit » et « Reste à facturer sur le produit » : non livrées, le CA produit n'est pas calculé par le domaine. Remplacées par trois totaux, **Montant des échéances**, **Facturé** (facturée + encaissée) et **Encaissé**, en ligne sous l'alerte.
- Variante « Facturé d'avance » : non livrée, faute de CA produit.
- Alerte : le message et la règle suivent la maquette ; la mention « seuil critique : 15 jours » est omise de la ligne de détail (le seuil franchi est dans le message).
- Colonne Retard : « Sans objet » (facturée ou encaissée), « Pas encore due » ou « N jours de retard » ; le retard de 1 à 4 jours n'a ni badge ni couleur (sous le seuil).
- États (prévue, à facturer, facturée, encaissée) : pastille `statut` du projet (texte + teinte), sans icône par état.
- Colonne « encaissé » sans donnée : une échéance encaissée porte la date de facturation, pas de date d'encaissement (non importée).
- État vide : même texte que la maquette (« Aucune échéance n'est enregistrée pour ce projet. Elles apparaîtront ici dès qu'une échéance de facturation sera importée. »), ni tableau ni totaux.
- Marge masquée : le motif remplace les totaux, les cellules Montant disent « Masqué » ; absent de la maquette.
- La carte KPI « Facturé » de l'en-tête de la fiche reste « Indisponible » : elle n'est pas rebranchée dans cette story (hors périmètre, la fiche hors blocs n'est pas touchée).

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| TASK-137 | [DOC] | Écarts admis de l'échéancier | 0,5h |
| TASK-138 | [DB] | Tables echeance, alerte et seuil | 1,5h |
| TASK-139 | [BE] | Règle EcheanceNonFacturee avec horloge injectée | 2,5h |
| TASK-140 | [BE] | Import des échéances et anomalie incohérente | 2h |
| TASK-141 | [BE] | API des échéances | 1,5h |
| TASK-142 | [FE-WEB] | Bloc Échéancier sur la fiche projet | 2,5h |
| TASK-143 | [TEST] | Behat échéancier et parité écran/API | 2h |
| TASK-144 | [REV] | Revue DoD et fidélité US-009 | 1h |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

8/8 tasks complétées (100%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [ ] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [ ] Tests unitaires passent
- [ ] Tests d'intégration passent (dont droits écran et API)
- [ ] Documentation mise à jour (OpenAPI exporté)
