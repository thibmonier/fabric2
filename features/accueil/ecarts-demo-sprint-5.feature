# language: fr
# Story: US-041
Fonctionnalité: Décisions à prendre : variation de la semaine et tendance
  Afin de lire l'évolution de chaque projet critique sans ouvrir sa fiche
  En tant que directeur de projets
  Je veux voir « Cette semaine » et « 8 semaines » alimentés dans les décisions à prendre

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-3 La variation signée et la courbe d'atterrissage sont lues comme dans la liste des projets
    Soit je suis connecté avec le profil "Dominique"
    Et sur les décisions, le projet "Portail" de "camille-cp" est "critique"
    Et sur l'accueil du directeur, l'atterrissage du projet "Portail" est de "80.00" jours dimanche dernier et de "77.50" jours aujourd'hui
    Quand sur les décisions, j'ouvre l'accueil
    Alors sur l'accueil du directeur, la décision du projet "Portail" donne la variation "−2,50 j"
    Et sur l'accueil du directeur, la décision du projet "Portail" montre la courbe d'atterrissage

  @ecran @api
  Scénario: CA-3 L'API porte la même variation et la même tendance que l'écran
    Soit je suis connecté avec le profil "Dominique"
    Et sur les décisions, le projet "Portail" de "camille-cp" est "critique"
    Et sur l'accueil du directeur, l'atterrissage du projet "Portail" est de "80.00" jours dimanche dernier et de "77.50" jours aujourd'hui
    Quand sur les décisions, j'appelle l'API de l'accueil
    Alors sur l'accueil du directeur, l'API donne pour "Portail" la variation "-2.50" et une tendance de 8 points dont les deux derniers sont "80.00" et "77.50"

  @ecran @api
  Scénario: CA-4 Sans historique, les deux colonnes disent « Non disponible » et l'API ne dit rien
    Soit je suis connecté avec le profil "Dominique"
    Et sur les décisions, le projet "Portail" de "camille-cp" est "critique"
    Quand sur les décisions, j'ouvre l'accueil
    Alors sur l'accueil du directeur, la décision du projet "Portail" est non disponible pour "Cette semaine" et pour "8 semaines"
    Quand sur les décisions, j'appelle l'API de l'accueil
    Alors sur l'accueil du directeur, l'API ne donne pour "Portail" ni variation ni tendance connue
