# language: fr
# Story: US-038
Fonctionnalité: Liste des projets : écarts de la démonstration du sprint 3
  Afin de lire la liste comme sur la maquette
  En tant que directeur
  Je veux les chefs de projet affichés par leur nom

  # « Marge finale » sur une ligne : tests/Integration/Integration/EcartsDemoSprint3Test.php (feuille de style).

  Contexte:
    Soit les profils de démonstration chargés
    Et le jeu fictif de 12 projets est chargé
    Et l'environnement "test"

  @ecran
  Scénario: CA-4 La liste affiche les chefs de projet par leur nom
    Soit je suis connecté avec le profil "Dominique"
    Quand j'ouvre la liste des projets à l'écran
    Alors sur la liste des projets, aucun chef de projet n'est affiché par son code de compte
