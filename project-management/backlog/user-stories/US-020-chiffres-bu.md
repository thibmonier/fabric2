# US-020: Chiffres de pilotage de la BU

## Métadonnées
- **ID**: US-020
- **EPIC**: EPIC-004
- **Sprint**: sprint-6-bu_et_p1
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 8
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-018
- **Dépend de**: US-008, US-019
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 5.1 (ChiffresBu, formules) ; architecture/api.md (bu/chiffres)

## User Story

**En tant que** directeur de La Fabrique (P-002),
**je veux** les chiffres de pilotage de la BU,
**afin** de suivre l'entité.

## Conversation

- Où sont saisies les cibles (TACE 85 %, CA produit 240–320 k€, aligné sur la maquette `dashboard-finance`) au prototype ? → Table `seuil` historisée, semée par migration, modifiable sans redéploiement (décision du PO du 30/12/2026).
- Mois en cours ou dernier mois clos ? → Mois en cours « à date », tendance sur 6 mois (décision du PO du 30/12/2026).
- Fraîcheur : une source est « ancienne » au-delà de 2 jours (seuil en base, porté par US-023). L'API expose la date du dernier import de chaque source.
- Formules, sources et cibles : [ADR-009](../../../docs/adr/ADR-009-chiffres-bu.md).

## Critères d'Acceptation

### CA-1 (nominal) : Chiffres du mois
```gherkin
GIVEN le jeu fictif
WHEN l'accueil DP s'affiche
THEN TACE, intercontrat, congés, CA produit, marge, TJM réalisé, carnet et facturation du mois sont affichés avec leur cible quand elle existe
```

### CA-2 (alternatif) : Sous la cible
```gherkin
GIVEN un TACE de 80 %
WHEN l'accueil s'affiche
THEN il est signalé « sous la cible de 85 % » avec un libellé
```

### CA-3 (alternatif) : Tendance
```gherkin
GIVEN 6 mois de données
WHEN j'ouvre un chiffre
THEN sa tendance et le détail sont accessibles avec la formule
```

### CA-4 (erreur) : Accès CP
```gherkin
GIVEN le profil CP
WHEN il appelle GET /api/v1/bu/chiffres
THEN la réponse est 403
```

### CA-5 (erreur) : Données incomplètes
```gherkin
GIVEN un mois sans import de temps
WHEN les chiffres s'affichent
THEN les indicateurs concernés sont « non disponibles » avec la fraîcheur de la source
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Accueil DP > ChiffresBu (tuiles avec cible) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/bu/chiffres?mois= ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | fait_quotidien_projet, fait_quotidien_personne ; migration versionnée et réversible |

## Notes techniques

Formules Tace, CaProduit, TjmRealise, CarnetCommandes testées à 100 %. BuVoter.

## Écarts admis avec la maquette

Bloc de l'accueil (`chiffres-bu`) et détail (`chiffre-bu-detail`), clair et sombre : écrans fidèles aux maquettes, aux écarts suivants près.

- **Facturation du mois** : la sous-ligne « 110 000 € prévus au mois · 79 % à date » n'est pas affichée ; elle demande de lire les échéances *prévues* du mois, que la lecture des chiffres ne fait pas aujourd'hui (modification du modèle de lecture et de ses tests). La tuile dit « Échéances facturées dans le mois ».
- **Intercontrat** : « N personnes sans mission » n'est pas affiché pour la même raison (comptage par personne des affectations du mois, absent de la lecture). La tuile dit « Part des jours disponibles sans affectation ».
- **TJM** : intitulé « TJM réalisé » (et non « TJM moyen réalisé ») ; la sous-ligne dit « CA produit ÷ jours valorisés » : le TJM est calculé sur le CA produit, non sur le « facturé » de la maquette (ADR-009).
- **Tuiles** : valeur en 28 px (jeton de `CarteKpi`) au lieu de 30 px ; l'état « non disponible » garde la bordure pointillée mais le message explicatif générique est « Aucune donnée importée pour <mois> » (la maquette cite les échéances).
- **TJM masqué avec les coûts** (audit de mi-sprint) : le TJM suit le CA produit et la marge quand les coûts sont masqués (valeur, opérandes, tendance), car TJM × jours redonne le CA produit.

## Limites assumées (`shortcut:`)

- Jours ouvrés lundi à vendredi, jours fériés non retirés ; congés comptés par semaine dont le lundi tombe dans la période.
- Intercontrat mensuel jugé sur les seules semaines ayant une affectation ; jours affectés non plafonnés par personne.
- Pas de table de faits mensuels : lecture directe des tables sources, mesurée sous 200 ms (`ChiffresBuLectureTest`).
- Aucun index ajouté : la lecture tient le budget sans.

## Ce que l'écran consomme

`ChiffresBuHandler` (`__invoke(?string $mois)`) renvoie `ChiffresBu` (mois, fin, `list<ChiffreBu>` : code, libellé, unité `pct`/`eur`, formule, valeur, cibleMin/Max, niveau, motif de masquage, fraîcheur, tendance de 6 `PointChiffre`). Droit : `DroitChiffresBu::exigerVoir()` (`BU_VOIR_CHIFFRES`). Même contenu par `GET /api/v1/bu/chiffres`.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 5` | - |

_Les statuts des tasks sont suivis dans `.bmad/sprint-status.yaml`._

## Progression

TASK-278 (tuiles de l'accueil), TASK-280 (Behat écran, parité écran/API, budget de l'accueil : ≤ 15 requêtes SQL et < 2 s) et TASK-281 (revue de fidélité) faites ; le reste d'US-020 (handler, API, détail) l'était déjà.

0/0 tasks complétées (0%) <!-- dérivé de .bmad/sprint-status.yaml -->

## Definition of Done

Voir [definition-of-done.md](../../definition-of-done.md).

- [ ] Tous les critères d'acceptation validés (tests Behat ou PHPUnit par CA)
- [ ] Code reviewé
- [ ] Tests unitaires passent
- [ ] Tests d'intégration passent (dont droits écran et API)
- [ ] Documentation mise à jour (OpenAPI exporté)
