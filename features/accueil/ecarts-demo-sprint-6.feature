# language: fr
# Story: US-042
Fonctionnalité: Écarts de la démonstration du sprint 6 : alertes, menu et jeu fictif
  Afin de lire mes alertes en jours entiers et d'ouvrir mon point hebdomadaire depuis le menu
  En tant que chef de projet
  Je veux que l'accueil, le menu et le jeu fictif servent la démonstration

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran @api
  Scénario: CA-1 Une alerte de 99,99 jours se lit « 100 j » à l'écran et garde ses centièmes dans l'API
    Soit sur l'accueil du chef de projet, une alerte de consommé de "99.99" jours pour un budget de "80.00" jours
    Quand sur l'accueil du chef de projet, j'ouvre l'accueil
    Alors sur l'accueil du chef de projet, les alertes disent "100 j" et jamais "99,99"
    Et sur l'accueil du chef de projet, l'API des alertes donne la valeur "99.99"

  @ecran
  Scénario: CA-2 Le menu ouvre le point du premier projet sans point cette semaine
    Soit sur l'accueil du chef de projet, Camille a 2 projets dont le premier a déjà son point de la semaine
    Quand sur l'accueil du chef de projet, j'ouvre l'accueil
    Alors sur l'accueil du chef de projet, le lien « Point hebdomadaire » mène au point du second projet

  @ecran
  Scénario: CA-3 Tous les points sont faits : le menu ouvre l'historique, jamais la liste des projets
    Soit sur l'accueil du chef de projet, Camille a 2 projets qui ont déjà leur point de la semaine
    Quand sur l'accueil du chef de projet, j'ouvre l'accueil
    Alors sur l'accueil du chef de projet, le lien « Point hebdomadaire » mène au point du premier projet
    Et sur l'accueil du chef de projet, la page du lien n'est pas la liste des projets

  @ecran
  Scénario: CA-4 Le jeu fictif laisse un formulaire ouvert et la synthèse à proposer pour les trois projets de Camille
    Soit sur l'accueil du chef de projet, le jeu fictif de demo est chargé
    Quand sur l'accueil du chef de projet, j'ouvre le point hebdomadaire du projet "PRJ-001"
    Alors sur l'accueil du chef de projet, le formulaire du point est ouvert sans point de la semaine et propose « Proposer une synthèse »
