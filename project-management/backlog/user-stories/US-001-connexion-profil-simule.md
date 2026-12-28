# US-001: Connexion par profil simulé et coque d'accueil

## Métadonnées
- **ID**: US-001
- **EPIC**: EPIC-001
- **Sprint**: sprint-1-walking_skeleton (prévisionnel)
- **Statut**: suivi dans .bmad/sprint-status.yaml
- **Points**: 5
- **Priorité (MoSCoW)**: Must
- **Persona**: P-001
- **Créé le**: 2026-12-28
- **Mis à jour**: 2026-12-28

## Traçabilité
- **Implements**: FR-019, FR-012
- **Dépend de**: aucune
- **Bloque**: US-002, US-017, US-021
- **Spec Technique**: tech-spec § 4.1 (Authentification), § 7.1 ; architecture/security.md § 2

## User Story

**En tant que** chef de projet (P-001),
**je veux** choisir mon profil de démonstration et arriver sur mon accueil,
**afin** d'utiliser le prototype avec les droits de mon rôle.

## Conversation

- Faut-il un profil administrateur visible sur la page de connexion de démonstration ?
- Quel contenu minimal pour la coque d'accueil avant les alertes (sprint 4) ?

## Critères d'Acceptation

### CA-1 (nominal) : Connexion CP
```gherkin
GIVEN l'environnement demo et le profil « Camille, CP »
WHEN je choisis ce profil
THEN j'arrive sur l'accueil CP avec mon nom affiché et un cookie de session HttpOnly, Secure, SameSite=Lax
```

### CA-2 (alternatif) : Connexion DP
```gherkin
GIVEN le profil « Dominique, DP »
WHEN je le choisis
THEN j'arrive sur l'accueil DP, distinct de l'accueil CP
```

### CA-3 (alternatif) : Déconnexion
```gherkin
GIVEN une session ouverte
WHEN je me déconnecte
THEN la session est invalidée et /accueil me renvoie vers la page de connexion
```

### CA-4 (erreur) : Page absente en production
```gherkin
GIVEN l'environnement prod
WHEN j'appelle la page de connexion de démonstration ou POST /api/v1/session
THEN la réponse est 404
```

### CA-5 (erreur) : Accès sans session
```gherkin
GIVEN aucune session
WHEN j'appelle GET /api/v1/moi
THEN la réponse est 401 au format application/problem+json
```

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI (Twig / Live Components) | Page de choix du profil, coque base.html.twig (navigation, zone d'annonces ARIA) ; accessible au clavier, statuts avec libellé, français |
| API (API Platform) | POST/DELETE /api/v1/session, GET /api/v1/moi ; mêmes voters et mêmes handlers que l'écran, erreurs RFC 9457 |
| Persistance (Doctrine / PostgreSQL) | session en PostgreSQL ; table profil simulé (fixtures) ; migration versionnée et réversible |

## Notes techniques

Squelette Symfony 8.2 / FrankenPHP / PostgreSQL, compose.yaml, CI minimale et déploiement demo sur Railway inclus (walking skeleton). Port IdentityProvider.

## Tasks

| ID | Type | Description | Estimation |
|----|------|-------------|------------|
| - | - | Décomposition faite par `/bear-workflow:start 1` | - |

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
