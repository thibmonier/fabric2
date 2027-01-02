# language: fr
# Story: US-064
Fonctionnalité: Onglets de la fiche projet
  Afin de passer d'une vue du projet à l'autre sans revenir à la liste
  En tant que chef de projet
  Je veux naviguer dans la fiche par cinq onglets et savoir toujours où je suis

  # Fidélité aux maquettes *-onglets (clair, sombre, mobile) : écarts admis listés dans la fiche US-064.
  # Barre défilante à 375 px, cibles de 44 px et absence de débordement : tests/Js/onglets.test.mjs et Tools/verifier-mobile.sh.
  # Touches fléchées : tests/Js/onglets.test.mjs (logique) ; axe-core : Tools/axe-audit.mjs.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 Cinq onglets dans l'ordre de la maquette, l'onglet courant marqué en texte et par aria-current
    Soit sur les onglets du projet, le projet "Alpha" de "camille-cp"
    Quand sur les onglets du projet, j'ouvre l'onglet "Synthèse" du projet "Alpha"
    Alors sur les onglets du projet, la barre montre dans l'ordre "Synthèse, Staffing, Temps, Point hebdomadaire, Échéancier"
    Et sur les onglets du projet, l'onglet courant est "Synthèse", marqué par aria-current

  @ecran
  Plan du Scénario: CA-2 Choisir un onglet ouvre sa page, dont le fil d'Ariane nomme l'onglet
    Soit sur les onglets du projet, le projet "Alpha" de "camille-cp"
    Quand sur les onglets du projet, j'ouvre l'onglet "Synthèse" du projet "Alpha"
    Et sur les onglets du projet, je choisis l'onglet "<onglet>" dans la barre
    Alors sur les onglets du projet, la page s'intitule "<onglet>"
    Et sur les onglets du projet, l'onglet courant est "<onglet>", marqué par aria-current
    Et sur les onglets du projet, le fil d'Ariane nomme "<onglet>"

    Exemples:
      | onglet             |
      | Staffing           |
      | Temps              |
      | Point hebdomadaire |
      | Échéancier         |

  @ecran
  Scénario: CA-3 La barre se parcourt aux flèches et reste sous Turbo Drive
    Soit sur les onglets du projet, le projet "Alpha" de "camille-cp"
    Quand sur les onglets du projet, j'ouvre l'onglet "Temps" du projet "Alpha"
    Alors sur les onglets du projet, la barre se parcourt aux flèches et Turbo la navigue sans rechargement

  @ecran
  Scénario: CA-4 Les boutons et le menu contextuel ont disparu au profit des onglets
    Soit sur les onglets du projet, le projet "Alpha" de "camille-cp"
    Quand sur les onglets du projet, j'ouvre l'onglet "Synthèse" du projet "Alpha"
    Alors sur les onglets du projet, ni bouton « Voir le détail des temps » ni menu contextuel ne sont affichés
    Et sur les onglets du projet, le fil d'Ariane s'arrête sur le nom du projet

  @ecran
  Scénario: CA-6 Un chef de projet qui n'est pas responsable du projet reçoit 404 sur chaque onglet
    Soit sur les onglets du projet, le projet "Beta" de "autre-cp"
    Alors sur les onglets du projet, l'accès aux cinq onglets du projet "Beta" est refusé avec 404
