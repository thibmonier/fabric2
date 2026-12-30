# language: fr
# Story: US-018
Fonctionnalité: Décisions à prendre sur l'accueil du directeur
  Afin d'agir sans ouvrir chaque projet
  En tant que directeur de projets
  Je veux voir chaque projet critique et chaque arbitrage ouvert comme une décision à prendre

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Chaque projet critique est une décision avec ses chiffres, sa cause et son action
    Soit je suis connecté avec le profil "Dominique"
    Et sur les décisions, le projet "Portail" de "camille-cp" est "critique"
    Et sur les décisions, le chef de projet a analysé le projet "Portail" cette semaine avec la synthèse "Recette usager plus longue que prévu."
    Et sur les décisions, le projet "Logistique" de "alex-cp" est "critique"
    Et sur les décisions, le projet "Intranet" de "camille-cp" est "sous contrôle"
    Quand sur les décisions, j'ouvre l'accueil
    Alors sur les décisions, le bloc compte 2 décisions
    Et sur les décisions, le projet "Portail" est une décision de nature "analyse"
    Et sur les décisions, la décision du projet "Portail" dit "Recette usager plus longue que prévu."
    Et sur les décisions, la décision du projet "Portail" dit "Dérive"
    Et sur les décisions, la décision du projet "Portail" propose l'action "Décider"
    Et sur les décisions, le projet "Intranet" n'est pas une décision

  @ecran
  Scénario: CA-2 Un projet orange déjà analysé reste à surveiller sans être une décision
    Soit je suis connecté avec le profil "Dominique"
    Et sur les décisions, le projet "Intranet" de "camille-cp" est "à surveiller"
    Et sur les décisions, le chef de projet a analysé le projet "Intranet" cette semaine avec la synthèse "Sous surveillance, rien à trancher."
    Quand sur les décisions, j'ouvre l'accueil
    Alors sur les décisions, le bloc compte 0 décisions
    Et sur les décisions, le projet "Intranet" n'est pas une décision
    Et sur les décisions, le projet "Intranet" reste à surveiller

  @ecran
  Scénario: CA-3 Un arbitrage ouvert est une décision avec un accès direct à la réponse
    Soit je suis connecté avec le profil "Dominique"
    Et sur les décisions, le projet "Intranet" de "camille-cp" est "à surveiller"
    Et sur les décisions, une demande d'arbitrage ouverte "Décaler la bêta d'une semaine ?" sur le projet "Intranet"
    Quand sur les décisions, j'ouvre l'accueil
    Alors sur les décisions, le projet "Intranet" est une décision de nature "arbitrage"
    Et sur les décisions, la décision du projet "Intranet" dit "Décaler la bêta d'une semaine ?"
    Et sur les décisions, la décision du projet "Intranet" propose l'action "Répondre à l'arbitrage"
    Et sur les décisions, la décision du projet "Intranet" mène à la réponse de l'arbitrage

  @ecran
  Scénario: CA-4 Un rouge sans point hebdomadaire le dit
    Soit je suis connecté avec le profil "Dominique"
    Et sur les décisions, le projet "Logistique" de "alex-cp" est "critique"
    Quand sur les décisions, j'ouvre l'accueil
    Alors sur les décisions, le projet "Logistique" est une décision de nature "sans_analyse"
    Et sur les décisions, la décision du projet "Logistique" dit "Aucune analyse du chef de projet"
    Et sur les décisions, la décision du projet "Logistique" propose l'action "Demander l'analyse"

  @ecran @api
  Scénario: CA-5 Le chef de projet ne reçoit pas le bloc, à l'écran comme dans l'API
    Soit je suis connecté avec le profil "Camille"
    Et sur les décisions, le projet "Portail" de "camille-cp" est "critique"
    Quand sur les décisions, j'ouvre l'accueil
    Alors sur les décisions, l'accueil n'a pas le bloc des décisions
    Quand sur les décisions, j'appelle l'API de l'accueil
    Alors sur les décisions, l'API ne porte pas le bloc des décisions

  @ecran @api
  Scénario: Parité : l'écran et l'API portent les mêmes décisions dans le même ordre
    Soit je suis connecté avec le profil "Dominique"
    Et sur les décisions, le projet "Portail" de "camille-cp" est "critique"
    Et sur les décisions, le projet "Logistique" de "alex-cp" est "critique"
    Et sur les décisions, le projet "Intranet" de "camille-cp" est "à surveiller"
    Et sur les décisions, une demande d'arbitrage ouverte "Décaler la bêta ?" sur le projet "Intranet"
    Quand sur les décisions, j'ouvre l'accueil
    Et sur les décisions, j'appelle l'API de l'accueil
    Alors sur les décisions, l'API porte les mêmes décisions dans le même ordre que l'écran
