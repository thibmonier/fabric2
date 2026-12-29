# language: fr
# Story: US-011, US-012, US-013
Fonctionnalité: Point hebdomadaire prérempli
  Afin de remplir mon point en moins de 10 minutes
  En tant que chef de projet
  Je veux un point prérempli par les valeurs de la semaine précédente et les chiffres importés

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @api
  Scénario: US-011 CA-1 Les valeurs précédentes et les chiffres importés sont repris
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Et sur le point hebdomadaire, le projet "Alpha" a un point de la semaine précédente avec la note "Recette en cours"
    Quand sur le point hebdomadaire, j'ouvre le nouveau point du projet "Alpha"
    Alors la réponse a le statut 200
    Et sur le point hebdomadaire, la note reprise est "Recette en cours"
    Et sur le point hebdomadaire, les chiffres préremplis sont 98.00, 12.50 et 110.50

  @api
  Scénario: US-011 CA-2 Premier point : seuls les chiffres importés sont préremplis
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'ouvre le nouveau point du projet "Alpha"
    Alors sur le point hebdomadaire, aucune valeur précédente n'est reprise
    Et sur le point hebdomadaire, les chiffres préremplis sont 98.00, 12.50 et 110.50

  @api
  Scénario: US-011 CA-4 Un second point de la semaine est refusé et le point existant est proposé
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec la note "Premier"
    Et sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec la note "Second"
    Alors la réponse a le statut 409
    Et sur le point hebdomadaire, le refus cite le point existant
    Et sur le point hebdomadaire, le projet "Alpha" compte 1 point

  @api
  Scénario: US-011 CA-5 Le point d'un projet d'un autre chef de projet est refusé
    Soit sur le point hebdomadaire, un projet "Beta" de "alex-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'ouvre le nouveau point du projet "Beta"
    Alors la réponse a le statut 403
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Beta" avec la note "Intrus"
    Alors la réponse a le statut 403
    Et sur le point hebdomadaire, le projet "Beta" compte 0 point
