# language: fr
# Story: US-001
Fonctionnalité: Connexion par profil simulé et coque d'accueil
  Afin d'utiliser le prototype avec les droits de mon rôle
  En tant que chef de projet
  Je veux choisir mon profil de démonstration et arriver sur mon accueil

  Contexte:
    Soit les profils de démonstration chargés

  @ecran
  Scénario: CA-1 Connexion d'un chef de projet par l'écran
    Soit l'environnement "test"
    Quand je choisis le profil "Camille" sur la page de connexion
    Alors le cookie de session est HttpOnly, Secure et SameSite=Lax
    Et j'arrive sur l'accueil "CP"
    Et mon nom "Camille" est affiché dans la coque

  @api
  Scénario: CA-1 Connexion d'un chef de projet par l'API
    Soit l'environnement "test"
    Quand j'ouvre une session API avec le profil "camille-cp"
    Alors la réponse a le statut 201
    Et le cookie de session est HttpOnly, Secure et SameSite=Lax
    Et la réponse JSON contient "nom" égal à "Camille"
    Et la réponse JSON contient "role" égal à "CP"

  @ecran
  Scénario: CA-2 Connexion d'un directeur, accueil distinct de celui du chef de projet
    Soit l'environnement "test"
    Quand je choisis le profil "Dominique" sur la page de connexion
    Alors j'arrive sur l'accueil "DP"
    Et l'accueil n'est pas celui du chef de projet

  @ecran
  Scénario: CA-3 Déconnexion par l'écran
    Soit l'environnement "test"
    Et je suis connecté avec le profil "Camille"
    Quand je me déconnecte
    Et j'appelle "GET" "/accueil"
    Alors je suis renvoyé vers la page de connexion

  @api
  Scénario: CA-3 Déconnexion par l'API
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "camille-cp"
    Quand je ferme la session API
    Alors la réponse a le statut 204
    Et j'appelle "GET" "/api/v1/moi"
    Et la réponse a le statut 401

  @ecran @api
  Scénario: CA-4 Page de connexion et ouverture de session absentes en production
    Soit l'environnement "prod"
    Quand j'appelle "GET" "/connexion"
    Alors la réponse a le statut 404
    Quand j'ouvre une session API avec le profil "camille-cp"
    Alors la réponse a le statut 404

  @api
  Scénario: CA-5 Accès à /api/v1/moi sans session
    Soit l'environnement "test"
    Quand j'appelle "GET" "/api/v1/moi"
    Alors la réponse a le statut 401
    Et la réponse est au format "application/problem+json"
    Et la réponse JSON contient "status" égal à 401
