# US-025: Proposition de synthèse IA du point hebdomadaire

## Métadonnées
- **ID**: US-025
- **EPIC**: EPIC-006
- **Sprint**: sprint-6-bu_et_p1 (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Should
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-030
- **Dépend de**: US-011
- **Bloque**: aucune
- **Spec Technique**: tech-spec § 7.5 ; architecture/security.md § 6

## User Story

**En tant que** chef de projet (P-001),
**je veux** une proposition de synthèse de mon point,
**afin** de gagner du temps.

## Conversation

- Quel fournisseur pour la démonstration tant que D8 n'est pas tranché ?
- Le CP peut-il éditer la proposition avant validation ?

## Critères d'Acceptation

### CA-1 (nominal) : Proposition
```gherkin
GIVEN un point rempli et la fonction activée
WHEN je demande la synthèse
THEN une proposition s'affiche, marquée « proposition, à valider »
```

### CA-2 (alternatif) : Validation
```gherkin
GIVEN une proposition
WHEN je la valide
THEN elle est enregistrée comme synthèse du point avec mon nom
```

### CA-3 (alternatif) : Pseudonymisation
```gherkin
GIVEN un point citant une personne
WHEN la synthèse est demandée
THEN le texte envoyé contient son code, jamais son nom, et aucun chiffre
```

### CA-4 (erreur) : Fonction coupée
```gherkin
GIVEN IA_ACTIVE=0
WHEN j'ouvre le point ou j'appelle POST /api/v1/points-hebdo/{id}/synthese
THEN le bouton est absent et l'API répond 503
```

### CA-5 (erreur) : Plafond atteint
```gherkin
GIVEN 20 synthèses déjà demandées aujourd'hui
WHEN j'en demande une autre
THEN la réponse est 429 et l'appel n'est pas envoyé
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | PointHebdo > bouton Synthèse et bloc Proposition ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST /api/v1/points-hebdo/{id}/synthese ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | appel_ia (sans contenu) ; migration versionnée et réversible |

## Notes techniques

Port AssistantRedaction, adaptateur simulé en test et en démonstration sans fournisseur.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 5` | - |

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
