# US-037: Mon compte

## Métadonnées
- **ID**: US-037
- **EPIC**: EPIC-005
- **Sprint**: sprint-3-alignement_maquettes
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 3
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-019
- **Dépend de**: US-026, US-029
- **Bloque**: -
- **Maquette de référence**: Mon compte (US-026)
- **Spec Technique**: ADR-007 (front Symfony UX) ; design/theme.css

## User Story

**En tant que** utilisateur de l'application,
**je veux** un écran Mon compte avec mon identité, mon rôle, mon mode de connexion et mon thème,
**afin** de vérifier mes informations et gérer mes préférences.

## Écarts admis avec la maquette

- Pas de gestion de mot de passe ni d'e-mail : les profils sont simulés ; elle viendra avec le vrai fournisseur d'identité.
- La ligne « Initiales » de la carte Identité est omise : l'avatar de 56 px les montre déjà, et la répéter n'apprend rien.
- La ligne Thème nomme le thème courant en toutes lettres (« Thème : Clair ») en plus du sélecteur segmenté, pour qu'il ne soit pas porté par le seul contraste du segment actif.
- Le rôle affiche le libellé de l'application (« Chef de projet »), pas celui de la maquette (« Cheffe de projet »).

## Critères d'Acceptation

### CA-1 (nominal) : Informations
```gherkin
GIVEN un utilisateur connecté
WHEN j'ouvre « Mon compte » depuis le menu utilisateur
THEN je vois mon nom, mon rôle, le mode « profil simulé » et mon thème
```

### CA-2 (alternatif) : Thème
```gherkin
GIVEN Mon compte
WHEN je choisis le thème sombre
THEN il est enregistré comme depuis l'en-tête
```

### CA-3 (erreur) : Non connecté
```gherkin
GIVEN aucune session
WHEN j'ouvre /mon-compte
THEN je suis redirigé vers la connexion
```

### CA-4 (nominal) : Fidélité
```gherkin
GIVEN l'écran et sa maquette, en thème clair puis sombre
WHEN je les compare côte à côte
THEN seuls subsistent les écarts justifiés par la conception, listés dans cette fiche
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI | Route `/mon-compte`, gabarit avec composants US-030 |
| API | Réutilise `GET /api/v1/moi` et `PUT /api/v1/moi/preferences` |

## Contraintes communes

- CSP `style-src 'self'` : aucun `style=`, classes CSS sur les seuls tokens de `assets/styles/theme.css`.
- Données absentes : état vide explicite, jamais de chiffre inventé.
- Les attributs `data-*` utilisés par les tests sont conservés.
