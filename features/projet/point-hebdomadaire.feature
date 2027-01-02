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
    Alors la réponse a le statut 404
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Beta" avec la note "Intrus"
    Alors la réponse a le statut 404
    Et sur le point hebdomadaire, le projet "Beta" compte 0 point

  @api
  Scénario: US-012 CA-1 Les quatre axes sont cotés avec leur tendance et enregistrés avec le point
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec le statut "vert", les axes verts et sans justification
    Alors la réponse a le statut 201
    Et sur le point hebdomadaire, le point enregistré porte 4 cotations avec leur tendance

  @api
  Scénario: US-012 CA-3 Un statut plus favorable que le pire axe est accepté avec une justification
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec le statut "orange", l'axe "delais" rouge et la justification "Plan d'action validé"
    Alors la réponse a le statut 201

  @api
  Scénario: US-012 CA-4 Un statut plus favorable que le pire axe sans justification est refusé sur le champ
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec le statut "orange", l'axe "delais" rouge et sans justification
    Alors la réponse a le statut 422
    Et sur le point hebdomadaire, le message désigne le champ "justification"
    Et sur le point hebdomadaire, le projet "Alpha" compte 0 point

  @api
  Scénario: US-012 CA-5 Le seuil critique impose le rouge affiché
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 140 j consommés et 5 j de reste à faire
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec le statut "vert", les axes verts et la justification "Révision du budget en cours"
    Alors la réponse a le statut 201
    Et sur le point hebdomadaire, le statut saisi est "vert" et le statut affiché est "rouge"

  @api
  Scénario: US-013 CA-1 Un jalon décalé de 7 jours donne une dérive de 7 jours
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Et sur le point hebdomadaire, le projet "Alpha" a un jalon dans 21 jours
    Et sur le point hebdomadaire, le projet "Alpha" a un point de la semaine précédente avec le jalon dans 21 jours et la confiance 4
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec la confiance 3 et le jalon décalé à 28 jours
    Alors la réponse a le statut 201
    Et sur le point hebdomadaire, la dérive du jalon est de 7 jours

  @api
  Scénario: US-013 CA-2 Un jalon inchangé donne une dérive de 0 jour
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Et sur le point hebdomadaire, le projet "Alpha" a un jalon dans 21 jours
    Et sur le point hebdomadaire, le projet "Alpha" a un point de la semaine précédente avec le jalon dans 21 jours et la confiance 4
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec la confiance 4 et le jalon inchangé
    Alors sur le point hebdomadaire, la dérive du jalon est de 0 jours

  @api
  Scénario: US-013 CA-3 La confiance de la semaine précédente est préremplie
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Et sur le point hebdomadaire, le projet "Alpha" a un jalon dans 21 jours
    Et sur le point hebdomadaire, le projet "Alpha" a un point de la semaine précédente avec le jalon dans 21 jours et la confiance 3
    Quand sur le point hebdomadaire, j'ouvre le nouveau point du projet "Alpha"
    Alors sur le point hebdomadaire, la confiance préremplie est 3

  @api
  Scénario: US-013 CA-4 Une confiance hors bornes est refusée
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Et sur le point hebdomadaire, le projet "Alpha" a un jalon dans 21 jours
    Quand sur le point hebdomadaire, j'enregistre le point du projet "Alpha" avec la confiance 6 et le jalon inchangé
    Alors la réponse a le statut 422
    Et sur le point hebdomadaire, le message désigne le champ "confianceJalon"

  @api
  Scénario: US-013 CA-5 Un projet sans jalon désactive la confiance
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'ouvre le nouveau point du projet "Alpha"
    Alors sur le point hebdomadaire, la confiance est désactivée avec l'explication "aucun jalon à venir"

  @ecran
  Scénario: US-011 CA-1 écran : la note de la semaine précédente est reprise dans le formulaire
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Et sur le point hebdomadaire, le projet "Alpha" a un point de la semaine précédente avec la note "Recette en cours"
    Quand sur le point hebdomadaire, j'ouvre l'écran du projet "Alpha"
    Alors la réponse a le statut 200
    Et sur le point hebdomadaire, l'écran reprend la note "Recette en cours"

  @ecran
  Scénario: US-011 CA-4 écran : le point existant est proposé à la place d'un doublon
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'ouvre l'écran du projet "Alpha"
    Et sur le point hebdomadaire, je publie à l'écran sans rien changer
    Et sur le point hebdomadaire, j'ouvre l'écran du projet "Alpha"
    Alors sur le point hebdomadaire, l'écran propose le point existant à la place du formulaire
    Et sur le point hebdomadaire, le projet "Alpha" compte 1 point

  @ecran
  Scénario: US-011 CA-5 écran : le point d'un projet d'un autre chef de projet est refusé
    Soit sur le point hebdomadaire, un projet "Beta" de "alex-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'ouvre l'écran du projet "Beta"
    Alors la réponse a le statut 404

  @ecran
  Scénario: US-012 CA-4 écran : la justification manquante est signalée sur le champ
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'ouvre l'écran du projet "Alpha"
    Et sur le point hebdomadaire, je publie à l'écran avec le statut "orange", l'axe "delais" rouge et sans justification
    Alors sur le point hebdomadaire, l'écran désigne le champ "justification"
    Et sur le point hebdomadaire, le projet "Alpha" compte 0 point

  @ecran
  Scénario: US-012 CA-5 écran : le seuil critique impose le rouge affiché
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 140 j consommés et 5 j de reste à faire
    Quand sur le point hebdomadaire, j'ouvre l'écran du projet "Alpha"
    Alors sur le point hebdomadaire, l'écran annonce le rouge imposé
    Quand sur le point hebdomadaire, je publie à l'écran avec le statut "vert" et la justification "Budget en révision"
    Alors sur le point hebdomadaire, l'écran annonce le statut affiché "rouge"

  @ecran
  Scénario: US-013 CA-5 écran : sans jalon la confiance est désactivée avec son explication
    Soit sur le point hebdomadaire, un projet "Alpha" de "camille-cp" avec 98 j consommés et 12,5 j de reste à faire
    Quand sur le point hebdomadaire, j'ouvre l'écran du projet "Alpha"
    Alors sur le point hebdomadaire, l'écran désactive la confiance avec l'explication "aucun jalon à venir"
