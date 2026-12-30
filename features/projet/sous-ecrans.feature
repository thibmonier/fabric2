# language: fr
# Story: US-040
Fonctionnalité: Fiche projet en cinq blocs et sous-écrans dédiés
  Afin de lire l'essentiel d'un coup d'œil et d'accéder aux détails
  En tant que chef de projet
  Je veux une fiche conforme à la maquette dont chaque détail a son écran

  # Fidélité à fiche-projet et aux cinq sous-écrans (clair et sombre) : écarts admis listés dans la fiche US-040.
  # Droits des cinq routes (200, 403, 404) : tests/Integration/Projet/SousEcransDroitsTest.php.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 La fiche suit l'ordre de la maquette et ne porte plus les détails
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors sur la fiche projet, les blocs sont dans l'ordre : indicateurs, atterrissage, staffing, échéancier, calcul de la marge, notes
    Et sur la fiche projet, ni la saisie du reste à faire, ni son historique, ni le formulaire de note, ni celui d'arbitrage ne sont affichés

  @ecran
  Scénario: CA-1 La fiche résume l'échéancier à cinq lignes, le sous-écran les donne toutes
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "E1" de 1000 € prévue à "J-100", "encaissée"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "E2" de 1000 € prévue à "J-80", "encaissée"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "E3" de 1000 € prévue à "J-60", "facturée"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "E4" de 1000 € prévue à "J+20", "prévue"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "E5" de 1000 € prévue à "J+40", "prévue"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "E6" de 1000 € prévue à "J+60", "prévue"
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors sur l'échéancier, la fiche liste 5 échéances avec une date, un montant et un statut en toutes lettres
    Quand sur l'échéancier, j'ouvre l'échéancier complet du projet "Alpha"
    Alors sur l'échéancier, la fiche liste 6 échéances avec une date, un montant et un statut en toutes lettres

  @ecran
  Plan du Scénario: CA-2 Chaque détail a son écran, avec retour à la fiche
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Et sur la fiche projet, je suis le lien du sous-écran "<ecran>"
    Alors sur la fiche projet, le sous-écran s'intitule "<titre>"
    Et sur la fiche projet, le sous-écran renvoie à la fiche

    Exemples:
      | ecran         | titre                |
      | reste-a-faire | Reste à faire        |
      | notes         | Notes et décisions   |
      | echeancier    | Échéancier           |
      | staffing      | Staffing             |
      | arbitrage     | Demande d'arbitrage  |

  @ecran
  Scénario: CA-4 La fiche ne montre aucun euro quand la marge est masquée, sous-écrans compris
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 2 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Commande" de 20000 € prévue à "J-100", "encaissée"
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors le HTML de la fiche ne contient aucun euro
    Quand sur la fiche projet, je suis le lien du sous-écran "echeancier"
    Alors le HTML de la fiche ne contient aucun euro
