# language: fr
# Story: US-006
Fonctionnalité: Vendu, consommé, reste à faire et atterrissage sur la fiche projet
  Afin de connaître l'atterrissage de mon projet
  En tant que chef de projet
  Je veux voir vendu, consommé, reste à faire, atterrissage et dérive, avec la formule utilisée

  # Parité écran/API : tests/Integration/Parite/IndicateursPariteTest.php, aussi vérifiée ici (CA-3).
  # Euros du consommé, de l'atterrissage et marges : US-008 (coût par profil, masquage des coûts individuels).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 Atterrissage = consommé + reste à faire
    Soit un projet "Alpha" de "camille-cp" de 135 j vendus
    Et le projet "Alpha" a 98 j consommés
    Et le projet "Alpha" a 44.5 j de reste à faire
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'indicateur "consomme" affiche "98,00 j"
    Et l'indicateur "reste-a-faire" affiche "44,50 j"
    Et l'indicateur "atterrissage" affiche "142,50 j"

  @ecran
  Scénario: CA-2 Dérive = atterrissage - budget révisé
    Soit un projet "Alpha" de "camille-cp" de 120 j vendus
    Et le projet "Alpha" a 98 j consommés
    Et le projet "Alpha" a 44.5 j de reste à faire
    Et le projet "Alpha" a un budget révisé de 135 j
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'indicateur "derive" affiche "7,50 j"

  @ecran @api
  Scénario: CA-3 La formule et ses termes sont ceux de l'API
    Soit un projet "Alpha" de "camille-cp" de 135 j vendus
    Et le projet "Alpha" a 98 j consommés
    Et le projet "Alpha" a 44.5 j de reste à faire
    Quand j'ouvre la fiche du projet "Alpha"
    Et j'appelle l'API des indicateurs du projet "Alpha"
    Alors le détail de l'atterrissage affiche la formule "consomme + reste_a_faire"
    Et le détail de l'atterrissage est identique à celui de l'API

  @ecran @api
  Scénario: CA-4 Sans reste à faire saisi, l'atterrissage n'est pas calculé
    Soit un projet "Alpha" de "camille-cp" de 135 j vendus
    Et le projet "Alpha" a 98 j consommés
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'indicateur "reste-a-faire" affiche "non saisi"
    Et l'indicateur "atterrissage" affiche "non calculé"
    Et l'indicateur "derive" affiche "non calculée"
    Quand j'appelle l'API des indicateurs du projet "Alpha"
    Alors l'atterrissage de l'API n'est pas calculé

  @ecran @api
  Scénario: CA-5 Un projet sans temps a un consommé nul, sans erreur
    Soit un projet "Vide" de "camille-cp" sans aucun temps importé
    Quand j'ouvre la fiche du projet "Vide"
    Alors la réponse a le statut 200
    Et l'indicateur "consomme" affiche "0,00 j"
    Quand j'appelle l'API des indicateurs du projet "Vide"
    Alors la réponse a le statut 200
