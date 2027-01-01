# language: fr
# Story: US-044
Fonctionnalité: Sous-lignes des tuiles de la BU
  Afin de voir d'un coup d'œil ce qui est prévu au mois et combien de personnes sont sans mission
  En tant que directeur de projets
  Je veux une sous-ligne sous les tuiles « Facturation du mois » et « Intercontrat »

  # L'écran (accueil, détail) et l'API partagent le même handler : la sous-ligne dite est la même.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  Scénario: CA-1 La tuile Facturation du mois dit le prévu au mois et le pourcentage à date
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, des échéances prévues pour 110000 € dont 87000 € facturés ce mois-ci
    Quand sur les chiffres de la BU, j'ouvre l'accueil
    Alors sur les chiffres de la BU, la tuile "facturation" dit "110 000 € prévus au mois · 79 % à date"

  Scénario: CA-3 Sans échéance prévue, la sous-ligne le dit et ne dit jamais 0 % à date
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les chiffres de la BU, j'ouvre l'accueil
    Alors sur les chiffres de la BU, la tuile "facturation" dit "Aucune échéance prévue"
    Et sur les chiffres de la BU, la tuile "facturation" ne dit pas "à date"

  @api
  Scénario: CA-2 L'API donne le nombre de personnes sans mission avec la même phrase que l'écran
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, 4 personnes facturables dont 1 affectée la dernière semaine du mois dernier
    Quand sur les chiffres de la BU, je consulte le mois dernier
    Alors sur les chiffres de la BU, la sous-ligne de "intercontrat" est "3 personnes sans mission"
    Et sur les chiffres de la BU, la mesure "personnesSansMission" de "intercontrat" vaut "3"

  Scénario: CA-2 Le détail de l'intercontrat dit les personnes sans mission
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, 4 personnes facturables dont 1 affectée la dernière semaine du mois dernier
    Quand sur les chiffres de la BU, j'ouvre le détail de "intercontrat" pour le mois dernier
    Alors sur les chiffres de la BU, le détail dit "3 personnes sans mission"

  Scénario: CA-4 Quand tout le monde est affecté, la sous-ligne dit Personne sans mission
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, 3 personnes facturables dont 3 affectées la dernière semaine du mois dernier
    Quand sur les chiffres de la BU, j'ouvre le détail de "intercontrat" pour le mois dernier
    Alors sur les chiffres de la BU, le détail dit "Personne sans mission"

  @api
  Scénario: Les mesures de la facturation sont exposées par l'API
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, des échéances prévues pour 110000 € dont 87000 € facturés ce mois-ci
    Quand sur les chiffres de la BU, je consulte le mois en cours
    Alors sur les chiffres de la BU, la mesure "prevuDuMois" de "facturation" vaut "110000.00"
    Et sur les chiffres de la BU, la sous-ligne de "facturation" est "110 000 € prévus au mois · 79 % à date"
