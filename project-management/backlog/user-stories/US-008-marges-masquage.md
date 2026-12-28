# US-008: Marge vendue et marge à terminaison, avec masquage des coûts individuels

## Métadonnées
- **ID**: US-008
- **EPIC**: EPIC-002
- **Sprint**: sprint-2-fiche_projet (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 8
- **Priorité (MoSCoW)**: Must
- **Persona**: P-002
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-004
- **Dépend de**: US-006
- **Bloque**: US-020
- **Spec Technique**: tech-spec § 5.1 (MargeVendue, MargeATerminaison, PolitiqueMasquage), § 7.2 ; architecture/security.md § 3

## User Story

**En tant que** directeur de La Fabrique (P-002),
**je veux** comparer marge vendue et marge à terminaison,
**afin** de mesurer la marge perdue.

## Conversation

- Le seuil de masquage (moins de 3 personnes) convient-il à la finance (D5) ?
- Les achats sont-ils importés ou saisis au prototype ?

## Critères d'Acceptation

### CA-1 (nominal) : Deux marges et leur formule
```gherkin
GIVEN un projet du jeu fictif
WHEN le DP ouvre le détail d'une marge
THEN la formule du CDC §10 et ses termes sont affichés
```

### CA-2 (alternatif) : Écart de marge
```gherkin
GIVEN une marge à terminaison 8 points sous la marge vendue
WHEN la fiche s'affiche
THEN l'écart est signalé « rouge » avec un libellé, pas seulement une couleur
```

### CA-3 (alternatif) : Vue CP
```gherkin
GIVEN un projet de 6 personnes
WHEN le CP ouvre la fiche
THEN il voit les deux marges sans aucun coût par personne
```

### CA-4 (erreur) : Coût individuel déductible
```gherkin
GIVEN un projet dont le consommé porte sur 2 personnes
WHEN le CP ouvre la fiche ou l'API
THEN le coût et la marge à terminaison sont « masqués » avec la raison, dans les deux canaux
```

### CA-5 (erreur) : Montant de contrat nul
```gherkin
GIVEN un projet sans montant de contrat
WHEN la marge est calculée
THEN elle est affichée « non calculable » sans division par zéro
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | FicheProjet > Indicateurs (marges, détail de formule) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | GET /api/v1/projets/{id}/indicateurs ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | projet (montant_contrat, cout_prevu, achats), cout_profil, fait_quotidien_projet ; migration versionnée et réversible |

## Notes techniques

PolitiqueMasquage appliquée dans la requête de lecture, avant sérialisation. Tests de déduction par différence.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 2` | - |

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
