# Conception de l'API — `/api/v1`

Référence : [tech-spec.md](../tech-spec.md) § 4. API Platform 5, JSON-LD (Hydra) et JSON, contrat OpenAPI 3.1 exporté à
chaque livraison dans `docs/api/openapi.yaml` (NFR-025). Toute action de l'interface a une opération ici (API-01) ; un
test de parité échoue sinon.

## Règles communes

| Sujet | Règle |
|-------|-------|
| Authentification | Session serveur (cookie `HttpOnly`, `Secure`, `SameSite=Lax`), même session que l'interface |
| CSRF | En-tête `X-CSRF-Token` exigé sur `POST`, `PUT`, `PATCH`, `DELETE` |
| Droits | `security:` sur chaque opération via les voters du module Acces ; collections filtrées au périmètre du profil |
| Pagination | 30 éléments par page, `?page=`, maximum 100 (`itemsPerPage`) |
| Montants et jours | chaînes décimales (`"12.50"`), jamais de flottant JSON |
| Dates | ISO 8601 avec fuseau `Europe/Paris` |
| Erreurs | RFC 9457 `application/problem+json`, `violations[]` pour les erreurs de validation |
| Version | préfixe `/api/v1` ; rupture → `/api/v2`, ancienne version maintenue jusqu'à la livraison suivante |

## Opérations

| Méthode | Chemin | FR | Profils | Réponse |
|---------|--------|----|---------|---------|
| POST | `/session` | FR-019 | tous (dev/demo) | `204`, cookie de session |
| DELETE | `/session` | FR-019 | authentifié | `204` |
| GET | `/moi` | FR-019, FR-023 | authentifié | profil, droits, préférences |
| PUT | `/moi/preferences` | FR-023, FR-024 | authentifié | `200` |
| GET | `/accueil` | FR-012, FR-015, FR-017, FR-018 | CP, DP | blocs selon le profil |
| GET | `/projets` | FR-001 | CP (les siens), DP (tous) | collection triable `?order[derive]=desc` |
| GET | `/projets/{id}` | FR-002, FR-004 | `PROJET_VOIR` | fiche |
| GET | `/projets/{id}/indicateurs` | FR-002, FR-004 | `PROJET_VOIR` | valeurs + formule + termes |
| POST | `/lots/{id}/restes-a-faire` | FR-003 | `PROJET_SAISIR_RESTE_A_FAIRE` (CP sur ses projets) | `201` + saisie ; l'atterrissage est recalculé à la lecture |
| GET | `/lots/{id}/restes-a-faire` | FR-003 | `PROJET_VOIR` | historique |
| GET | `/projets/{id}/echeances` | FR-005 | `PROJET_VOIR` | échéancier |
| GET | `/projets/{id}/staffing?semaines=8` | FR-006 | `PROJET_VOIR` | par semaine, personne, profil, `nature` |
| GET | `/projets/{id}/points-hebdo/nouveau` | FR-007 | `PROJET_PILOTER` | point prérempli |
| POST | `/projets/{id}/points-hebdo` | FR-007, FR-008, FR-009 | `PROJET_PILOTER` | `201` ou `422` |
| GET | `/projets/{id}/points-hebdo` | FR-007 | `PROJET_VOIR` | historique |
| GET | `/projets/{id}/notes?q=&type=` | FR-010 | `PROJET_VOIR` | collection filtrée |
| POST | `/projets/{id}/notes` | FR-010 | `PROJET_ANNOTER` (CP du projet, DP) | `201` |
| POST | `/projets/{id}/arbitrages` | FR-011 | `PROJET_PILOTER` | `201` ou `422` |
| GET | `/arbitrages?statut=ouvert` | FR-011, FR-015 | DP ; CP (les siens) | collection |
| POST | `/arbitrages/{id}/reponse` | FR-011 | `ARBITRER` (DP) | `200` |
| GET | `/alertes` | FR-013 | périmètre du profil | triées gravité puis ancienneté |
| GET | `/alertes/{id}` | FR-014 | périmètre du profil | règle, valeur, seuil, lien d'action |
| GET | `/bu/chiffres?mois=` | FR-018 | DP | TACE, intercontrat, CA, marge, TJM, carnet, facturation, cibles |
| GET | `/bu/activite?semaines=4` | FR-017 | DP | ferme, provisoire, congés, sans mission, intercontrat |
| POST | `/imports` (multipart : `source`, `type`, `fichier`) | FR-020, FR-021, FR-022 | `IMPORTER` | `202` + lien de suivi ; `409` si import en cours |
| GET | `/imports/{id}` | FR-021 | `IMPORTER` | statut, lignes, anomalies |
| GET | `/imports/{id}/anomalies` | FR-020 | `IMPORTER` | collection |
| GET | `/correspondances?resolue=false` | FR-020 | `IMPORTER` | collection |
| PUT | `/correspondances/{id}` | FR-020 | `IMPORTER` | `200` |
| GET | `/sources/fraicheur` | FR-031 | authentifié | date du dernier import par source |
| POST | `/points-hebdo/{id}/synthese` | FR-030 | `PROJET_PILOTER`, fonction activée | `200` proposition marquée ; `503` si coupée |

## Exemples

### `GET /api/v1/projets/{id}/indicateurs` (profil CP)

```json
{
  "id": "0194f1c2-0001-7000-8000-000000000001",
  "periode": { "au": "2026-12-28" },
  "vendu": { "jours": "135.00", "euros": "94500.00" },
  "consomme": { "jours": "98.00" },
  "resteAFaire": { "jours": "44.50", "saisi": true },
  "atterrissage": { "jours": "142.50", "formule": "consomme + reste_a_faire", "termes": { "consomme": "98.00", "reste_a_faire": "44.50" } },
  "derive": { "jours": "7.50", "pourcentage": "5.56", "formule": "atterrissage - budget_revise", "termes": { "atterrissage": "142.50", "budget_revise": "135.00" } },
  "avancement": { "pourcentage": "68.77", "formule": "consomme / atterrissage", "termes": { "consomme": "98.00", "atterrissage": "142.50" } },
  "marges": {
    "vendue": { "pourcentage": "30.00", "statut": "calcule", "raison": null, "formule": "(montant_contrat - cout_prevu) / montant_contrat", "termes": { "montant_contrat": "94500.00", "cout_prevu": "66150.00" } },
    "aTerminaison": { "pourcentage": null, "statut": "masque", "raison": "Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d'une personne.", "formule": "(montant_contrat - cout_consomme - cout_reste_a_faire - achats) / montant_contrat", "termes": { "montant_contrat": null, "cout_consomme": null, "cout_reste_a_faire": null, "achats": null } },
    "ecart": { "points": null, "statut": "masque", "libelle": "Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d'une personne." }
  }
}
```

Livré par US-006 : un reste à faire non saisi donne `resteAFaire.saisi: false` et `jours`, `atterrissage`, `derive` et `avancement`
à `null` (jamais zéro). Livré par US-008 : `marges` (`vendue`, `aTerminaison`, `ecart`) avec `statut` `calcule`, `non_calculable` ou `masque` ; masquée (CP, moins de 3 personnes dans le consommé), une marge n'a ni valeur ni terme et dit sa `raison`, l'écart a le statut `masque` ; l'écart vaut `rouge`, `normal`, `non_calculable` ou `masque` et porte toujours un `libelle`. La gravité de la dérive et la fraîcheur des sources arrivent avec US-011.

### `POST /api/v1/lots/{id}/restes-a-faire` (profil CP)

```json
{ "jours": "12.5", "commentaire": "Reprise du périmètre" }
```

`201` : `{ "id": "…", "lotId": "…", "jours": "12.50", "commentaire": "Reprise du périmètre", "saisiPar": "camille-cp", "saisiLe": "2026-12-28T10:00:00+01:00" }`.
Valeur négative ou non numérique : `422` `application/problem+json`, `detail` « Champ « jours » : … » ; lot d'un autre projet : `403` ; lot inconnu : `404`.

### `POST /api/v1/projets/{id}/arbitrages` incomplet → `422`

```json
{
  "type": "/problemes/regle-metier",
  "title": "La demande d'arbitrage est incomplète",
  "status": 422,
  "violations": [
    { "propertyPath": "options", "message": "Proposez au moins deux options." },
    { "propertyPath": "echeance", "message": "Indiquez une date de décision." }
  ]
}
```

### `GET /api/v1/projets/{id}` hors périmètre (profil CP)

```json
{ "type": "/problemes/acces-refuse", "title": "Accès refusé", "status": 403 }
```

La même requête sur l'écran `/projets/{id}` renvoie aussi `403` (FR-019) : un seul voter, deux tests.

## Droits par profil (synthèse)

| Attribut | CP | DP | Administrateur |
|----------|----|----|----------------|
| `PROJET_VOIR` | ses projets | tous | aucun |
| `PROJET_PILOTER` (RAF, point, arbitrage) | ses projets | non | non |
| `PROJET_ANNOTER` | ses projets | tous | non |
| `ARBITRER` | non | oui | non |
| `BU_VOIR` | non | oui | non |
| `IMPORTER` | non | non | oui |
| Coûts et marge à terminaison | masqués si coût individuel déductible (NFR-012) | visibles | non |

Matrice complète et justification : [security.md](./security.md).
