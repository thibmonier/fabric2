# language: fr
# Story: US-027
Fonctionnalité: Fondations du front : police de la charte, navigation Turbo, CSP respectée
  Afin de retrouver le rendu des maquettes sans rechargement complet
  En tant qu'utilisateur de l'application
  Je veux la typographie de la charte et une navigation fluide sur toutes les pages

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Plus Jakarta Sans est servie par l'application
    Quand j'appelle "GET" "/connexion"
    Alors la police "Plus Jakarta Sans" est déclarée par les feuilles de style de la page
    Et le fichier de police déclaré est servi par l'application

  @ecran
  Scénario: CA-2 Chaque page charge Turbo avec le nonce de la CSP
    Quand j'appelle "GET" "/connexion"
    Alors la page charge les modules JavaScript avec le nonce de la CSP
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/projets"
    Alors la page charge les modules JavaScript avec le nonce de la CSP
    Et le module Turbo est déclaré dans la carte d'import

  @ecran
  Scénario: CA-3 La bascule de thème, la connexion et la déconnexion rechargent la page entière
    Quand j'appelle "GET" "/connexion"
    Alors le formulaire "/connexion" porte data-turbo="false"
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors le formulaire "/preferences/theme" porte data-turbo="false"
    Et le formulaire de déconnexion porte data-turbo="false"

  @ecran
  Scénario: CA-4 Aucun style inline et barre de progression Turbo sans balise style injectée
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/projets"
    Alors la page ne contient aucun attribut style
    Et le script de l'application neutralise la feuille de style de la barre de progression Turbo
    Et les feuilles de style de la page stylent la barre de progression Turbo
