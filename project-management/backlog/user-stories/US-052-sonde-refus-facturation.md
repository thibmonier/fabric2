# US-052: Sonde : distinguer un refus de facturation

## Métadonnées
- **ID**: US-052
- **EPIC**: EPIC-006
- **Sprint**: sprint-8-alertes_dashboards
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 1
- **Priorité (MoSCoW)**: Must
- **Persona**: P-004
- **Créé le**: 2027-01-01
- **Mis à jour**: 2027-01-01

## Traçabilité
- **Implements**: FR-030
- **Dépend de**: US-043
- **Bloque**: -
- **Maquette de référence**: Aucune : commande en ligne de commande, sans écran.
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** administrateur de la plateforme,
**je veux** que la commande de vérification des connecteurs distingue un compte sans crédit d'un service injoignable,
**afin** de savoir s'il faut réparer le réseau ou approvisionner le compte.

## Écarts admis avec la maquette

- Aucun écart : la sortie reste un mot d'état, la durée et le code HTTP, sans jamais reprendre le message du SDK ni la clé.

## Critères d'Acceptation

### CA-1 (nominal) : Crédit insuffisant
```gherkin
GIVEN une réponse 400 dont l'erreur indique un solde de crédit trop bas
WHEN la commande de vérification s'exécute
THEN Anthropic est indiqué « refusé : facturation » et non « injoignable »
```

### CA-2 (alternatif) : Autre erreur 400
```gherkin
GIVEN une réponse 400 sans rapport avec la facturation
WHEN la commande s'exécute
THEN Anthropic reste « injoignable (400) »
```

### CA-3 (erreur) : Aucun secret en sortie
```gherkin
GIVEN une clé posée et une réponse qui cite la requête
WHEN la commande s'exécute
THEN ni la clé, ni le message de l'erreur, ni le corps de la réponse ne figurent dans la sortie ni dans les journaux
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| CLI | Nouvel état `RefuseFacturation` de `EtatSonde`, libellé et code de sortie propres |
| Sécurité | Classement par le type d'erreur renvoyé, jamais par copie du message |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.

## Notes techniques

Essai du 01/01/2027 sur demo : « injoignable (400) » pour « credit balance is too low ». Le compte a depuis été approvisionné.

## Réalisation

- `EtatSonde::RefuseFacturation` (« refusé : facturation », code de sortie 2) ; classement par `ErrorType::BILLING_ERROR` (type structuré du SDK) ou, pour le 400 `invalid_request_error` réellement renvoyé par l'API sur demo le 01/01/2027 (« Your credit balance is too low… »), par la présence de « credit balance » dans le message, lu en mémoire et jamais repris dans le résultat, les journaux ni la sortie. Tout autre 400 reste « injoignable (400) ».
- Essai réel Anthropic réussi le 01/01/2027 après l'ajout de crédit (voir US-043).
