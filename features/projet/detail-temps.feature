# language: fr
# Story: US-062
Fonctionnalité: Détail des temps d'un projet par personne, profil, lot et semaine
  Afin d'expliquer le consommé et de repérer les temps non saisis
  En tant que chef de projet
  Je veux le détail des temps de mon projet, découpé par personne, profil ou lot, semaine par semaine

  # Fidélité à la maquette fiche-projet-temps : écarts admis dans la fiche US-062.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et nous sommes le "11/01/2027"
    Et sur le détail des temps, un projet "Alpha" de "camille-cp"
    Et sur le détail des temps, "Hugo" de profil "dev_back" a saisi "5" jours sur le lot "Socle" chaque semaine pendant 8 semaines à partir du "16/11/2026"
    Et sur le détail des temps, "Inès" de profil "dev_front" a saisi "4" jours sur le lot "Parcours" chaque semaine pendant 8 semaines à partir du "16/11/2026"
    Et je suis connecté avec le profil "Camille"

  @ecran @api
  Scénario: CA-1 Le détail par personne donne une ligne par personne, une colonne par semaine et les totaux
    Quand sur le détail des temps, j'ouvre le détail du projet
    Alors sur le détail des temps, le tableau compte 2 lignes et 8 semaines
    Et sur le détail des temps, la ligne "Hugo" totalise "40 j"
    Et sur le détail des temps, la ligne "Inès" totalise "32 j"
    Et sur le détail des temps, la semaine du "16/11/2026" totalise "9 j"
    Et sur le détail des temps, le total général est "72 j"
    Et sur le détail des temps, l'API donne le même tableau que l'écran

  @ecran @api
  Scénario: CA-2 Par profil et par lot, le total général reste celui de la fiche projet
    Quand sur le détail des temps, j'ouvre le détail du projet par "profil"
    Alors sur le détail des temps, la ligne "dev_back" totalise "40 j"
    Et sur le détail des temps, le total général est celui de la fiche projet
    Quand sur le détail des temps, j'ouvre le détail du projet par "lot"
    Alors sur le détail des temps, la ligne "Parcours" totalise "32 j"
    Et sur le détail des temps, le total général est celui de la fiche projet
    Et sur le détail des temps, l'API donne le même tableau que l'écran

  @ecran @api
  Scénario: CA-3 Les temps non saisis sont signalés en texte, jamais par la couleur seule
    Soit sur le détail des temps, "Léa" de profil "ux" est affectée "3" jours en "ferme" la semaine du "21/12/2026" sans aucun temps
    Quand sur le détail des temps, j'ouvre le détail du projet
    Alors sur le détail des temps, la cellule de "Léa" la semaine du "21/12/2026" dit "◆ 3 j non saisis"
    Et sur le détail des temps, la semaine du "21/12/2026" compte 1 signalement
    Et sur le détail des temps, l'API donne le même tableau que l'écran

  @ecran @api
  Scénario: CA-4 Sans temps importé, l'écran le dit avec la fraîcheur de la source
    Soit sur le détail des temps, un projet "Vide" de "camille-cp" sans aucun temps
    Quand sur le détail des temps, j'ouvre le détail du projet "Vide"
    Alors sur le détail des temps, l'écran dit "Aucun temps importé"
    Et sur le détail des temps, la fraîcheur de la source est affichée
    Et sur le détail des temps, aucun total n'est affiché

  @ecran @api
  Scénario: CA-5 Un chef de projet qui n'est pas responsable du projet ne le voit pas (404)
    Soit sur le détail des temps, un projet "Beta" de "autre-cp" sans aucun temps
    Quand sur le détail des temps, j'ouvre le détail du projet "Beta"
    Alors sur le détail des temps, l'accès est refusé avec 404
    Quand sur le détail des temps, j'appelle l'API du détail du projet "Beta"
    Alors sur le détail des temps, l'accès est refusé avec 404

  @ecran
  Scénario: Le directeur lit le détail des temps
    Quand je suis connecté avec le profil "Dominique"
    Et sur le détail des temps, j'ouvre le détail du projet
    Alors sur le détail des temps, le total général est "72 j"

  @ecran
  Scénario: Le choix du découpage et de la période met à jour le tableau
    Quand sur le détail des temps, j'ouvre le détail du projet
    Et sur le détail des temps, je choisis le découpage "profil"
    Alors sur le détail des temps, la ligne "dev_front" totalise "32 j"
    Quand sur le détail des temps, je choisis la période du "23/11/2026" au "06/12/2026"
    Alors sur le détail des temps, le tableau compte 2 lignes et 2 semaines
    Et sur le détail des temps, le total général est "18 j"

  @ecran
  Scénario: Une période illisible est refusée avec un message
    Quand sur le détail des temps, j'ouvre le détail du projet
    Et sur le détail des temps, je choisis la période du "demain" au "06/12/2026"
    Alors sur le détail des temps, l'écran refuse avec "Date attendue au format jj/mm/aaaa."

  @ecran
  Scénario: La fiche renvoie vers le détail des temps
    Quand sur le détail des temps, j'ouvre la fiche du projet
    Alors sur le détail des temps, la fiche renvoie vers le détail des temps
