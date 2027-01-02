# language: fr
# Story: US-003
Fonctionnalité: Liste de mes projets avec consommé, mêmes droits à l'écran et dans l'API
  Afin de voir lesquels de mes projets dérivent
  En tant que chef de projet
  Je veux la liste de mes projets avec leur consommé

  # Parité écran/API (API-01) : tests/Integration/Parite/ListeProjetsPariteTest.php, aussi vérifiée ici (CA-3).

  Contexte:
    Soit les profils de démonstration chargés
    Et le jeu fictif de 12 projets est chargé

  @ecran
  Scénario: CA-1 Un chef de projet voit ses 3 projets seulement, avec le consommé en jours
    Soit l'environnement "test"
    Et je suis connecté avec le profil "Camille"
    Quand j'ouvre la liste des projets à l'écran
    Alors la réponse a le statut 200
    Et la liste affiche 3 projets
    Et tous les projets affichés sont à "camille-cp"
    Et chaque projet affiche son consommé en jours

  @ecran
  Scénario: CA-2 Le directeur voit les 12 projets
    Soit l'environnement "test"
    Et je suis connecté avec le profil "Dominique"
    Quand j'ouvre la liste des projets à l'écran
    Alors la liste affiche 12 projets
    Et chaque projet affiche son consommé en jours

  @ecran @api
  Scénario: CA-3 Les mêmes 3 projets par l'API
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "camille-cp"
    Quand j'ouvre la liste des projets à l'écran
    Et j'appelle l'API des projets
    Alors la réponse a le statut 200
    Et l'API renvoie 3 projets
    Et l'API et l'écran listent les mêmes projets

  @ecran
  Scénario: CA-4 Le projet d'un autre chef de projet est refusé à l'écran
    Soit l'environnement "test"
    Et je suis connecté avec le profil "Camille"
    Quand j'ouvre à l'écran un projet de "alex-cp"
    Alors la réponse a le statut 404

  @api
  Scénario: CA-5 Le projet d'un autre chef de projet est refusé par l'API en problem+json
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "camille-cp"
    Quand j'appelle l'API sur un projet de "alex-cp"
    Alors la réponse a le statut 404
    Et la réponse est au format "application/problem+json"

  @api
  Scénario: Sans session, l'API des projets répond 401 en problem+json
    Soit l'environnement "test"
    Quand j'appelle "GET" "/api/v1/projets"
    Alors la réponse a le statut 401
    Et la réponse est au format "application/problem+json"
