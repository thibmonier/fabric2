# language: fr
# Story: US-055
Fonctionnalité: Accueils sans alerte : échéances à venir et dernier contrôle
  Afin de ne pas me demander si le système fonctionne quand rien ne déclenche d'alerte
  En tant que chef de projet ou directeur de projets
  Je veux voir mes prochaines échéances et la date du dernier contrôle des alertes

  # L'horloge est figée au 16/12/2026 à 10:00.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et sur l'accueil sans alerte, un projet de "camille-cp" dont le point de la semaine est fait
    Et sur l'accueil sans alerte, un jalon "Recette usager" dans 5 jours

  @ecran @api
  Scénario: CA-1 Le chef de projet voit ses échéances et le dernier contrôle, comme l'API d'accueil
    Soit sur l'accueil sans alerte, le dernier contrôle des alertes a fini le "2026-12-16T09:00:00+01:00"
    Et je suis connecté avec le profil "Camille"
    Quand sur l'accueil sans alerte, j'ouvre l'accueil
    Alors sur l'accueil sans alerte, les échéances listent "Recette usager" avec son projet
    Et sur l'accueil sans alerte, la carte des alertes dit "Dernier contrôle des alertes : aujourd'hui à 09:00"
    Et sur l'accueil sans alerte, l'API d'accueil donne la même échéance "Recette usager" et le même dernier contrôle

  @ecran
  Scénario: CA-2 Le directeur voit le même dernier contrôle que l'administrateur
    Soit sur l'accueil sans alerte, le dernier contrôle des alertes a fini le "2026-12-15T08:30:00+01:00"
    Et je suis connecté avec le profil "Dominique"
    Quand sur l'accueil sans alerte, j'ouvre l'accueil
    Alors sur l'accueil sans alerte, la carte des alertes dit "Dernier contrôle des alertes : le 15/12 à 08:30"

  @ecran
  Scénario: CA-3 Sans contrôle enregistré, la carte le dit sans date inventée
    Soit je suis connecté avec le profil "Camille"
    Quand sur l'accueil sans alerte, j'ouvre l'accueil
    Alors sur l'accueil sans alerte, la carte des alertes dit "Aucun contrôle des alertes enregistré"
