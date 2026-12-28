# language: fr
# Story: US-021
Fonctionnalité: Thème clair par défaut et thème sombre conservé
  Afin de travailler confortablement
  En tant que chef de projet
  Je veux choisir entre le thème clair et le thème sombre

  # CA-5 (contraste texte/fond ≥ 4,5:1 dans les deux thèmes) : Tools/axe-audit.mjs, voir README, section « Accessibilité ».

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Clair par défaut, même sur un système en mode sombre
    Soit un système en mode sombre
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors le thème appliqué dès le premier rendu est "clair"

  @ecran
  Scénario: CA-2 Le choix du thème sombre est conservé à la reconnexion, sans flash
    Soit je suis connecté avec le profil "Camille"
    Et j'ai choisi le thème sombre à l'écran
    Quand je me déconnecte
    Et je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors le thème appliqué dès le premier rendu est "sombre"

  @api @ecran
  Scénario: CA-3 Le choix par l'API s'applique à l'écran suivant
    Soit je suis connecté avec le profil "Camille"
    Quand je choisis le thème "sombre" par l'API
    Alors la réponse a le statut 200
    Quand j'ouvre l'écran "/projets"
    Alors le thème appliqué dès le premier rendu est "sombre"

  @api
  Scénario: CA-4 Un thème inconnu est refusé en 422
    Soit j'ouvre une session API avec le profil "camille-cp"
    Quand je choisis le thème "violet" par l'API
    Alors la réponse a le statut 422
    Et la réponse est au format "application/problem+json"
    Quand j'appelle "GET" "/api/v1/moi"
    Alors la réponse JSON contient "theme" égal à "clair"
