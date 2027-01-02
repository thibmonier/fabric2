# language: fr
# Story: US-010
Fonctionnalité: Staffing prévu à 8 semaines par personne et par profil
  Afin de repérer un trou dans le staffing
  En tant que chef de projet
  Je veux voir les jours affectés par semaine, par personne et par profil

  # Fidélité à la maquette staffing-projet (clair et sombre) : écarts admis listés dans la fiche US-010.
  # axe-core : Tools/axe-audit.mjs (README, section « Accessibilité »).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 Le staffing montre par semaine les jours par personne et par profil
    Soit sur le staffing, le projet "Alpha" de "camille-cp"
    Et sur le staffing, "Julie" de profil "dev_back" est affectée 5 jours en semaine 0 et 4 jours en semaine 1, "ferme"
    Et sur le staffing, "Paul" de profil "qa" est affecté 3 jours en semaine 1, "ferme"
    Quand sur le staffing, j'ouvre la fiche du projet "Alpha"
    Alors sur le staffing, la fiche montre 8 semaines
    Et sur le staffing, "Julie" a "5 j ferme" en semaine 0 et "4 j ferme" en semaine 1
    Et sur le staffing, le profil "dev_back" totalise "9 j"
    Et sur le staffing, le profil "qa" totalise "3 j"

  @ecran
  Scénario: CA-2 Ferme et provisoire sont distingués par un libellé
    Soit sur le staffing, le projet "Alpha" de "camille-cp"
    Et sur le staffing, "Julie" de profil "dev_back" est affectée 5 jours en semaine 0 et 4 jours en semaine 1, "ferme"
    Et sur le staffing, "Julie" est affectée 2 jours en semaine 2, "provisoire"
    Quand sur le staffing, j'ouvre la fiche du projet "Alpha"
    Alors sur le staffing, "Julie" a "2 j provisoire" en semaine 2

  @ecran
  Scénario: CA-3 Une semaine sans affectation est signalée
    Soit sur le staffing, le projet "Alpha" de "camille-cp"
    Et sur le staffing, "Julie" de profil "dev_back" est affectée 5 jours en semaine 0 et 4 jours en semaine 1, "ferme"
    Quand sur le staffing, j'ouvre la fiche du projet "Alpha"
    Alors sur le staffing, la semaine 5 est signalée "Aucune affectation"

  Scénario: CA-4 Une affectation vers un projet inconnu est une anomalie « identifiant_inconnu »
    Soit sur le staffing, le projet "Alpha" de "camille-cp"
    Et sur le staffing, la personne "Julie" de profil "dev_back" existe
    Quand sur le staffing, j'importe le fichier d'affectations suivant :
      | cle_source | collaborateur | projet    | semaine | jours | nature |
      | A-1        | @Julie        | @Alpha    | @S0     | 5     | ferme  |
      | A-2        | @Julie        | P-INCONNU | @S0     | 5     | ferme  |
    Alors sur le staffing, l'import compte 1 anomalie de type "identifiant_inconnu" sur la ligne 3
    Et sur le staffing, la base compte 1 affectation

  @ecran
  Scénario: CA-5 Une absence est indiquée en jours, sans aucun motif
    Soit sur le staffing, le projet "Alpha" de "camille-cp"
    Et sur le staffing, "Julie" de profil "dev_back" est affectée 5 jours en semaine 0 et 4 jours en semaine 1, "ferme"
    Et sur le staffing, "Julie" est absente 5 jours en semaine 3
    Quand sur le staffing, j'ouvre la fiche du projet "Alpha"
    Alors sur le staffing, "Julie" a "5 j absence" en semaine 3
    Et sur le staffing, le bloc ne contient aucun motif d'absence

  @ecran @api
  Scénario: La fiche et l'API disent la même chose, avec les mêmes droits
    Soit sur le staffing, le projet "Alpha" de "camille-cp"
    Et sur le staffing, le projet "Beta" de "alex-cp"
    Et sur le staffing, "Julie" de profil "dev_back" est affectée 5 jours en semaine 0 et 4 jours en semaine 1, "ferme"
    Quand sur le staffing, j'ouvre la fiche du projet "Alpha"
    Et sur le staffing, j'appelle l'API du projet "Alpha"
    Alors sur le staffing, l'API répond 200
    Et sur le staffing, la fiche et l'API donnent les mêmes personnes et les mêmes semaines
    Quand sur le staffing, j'appelle l'API du projet "Beta"
    Alors sur le staffing, l'API répond 404
