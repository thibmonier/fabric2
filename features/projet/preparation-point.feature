# language: fr
# Story: US-070
Fonctionnalité: Préparer le point CP / DP avec l'IA
  Afin de gagner du temps et de ne rien inventer
  En tant que directeur de La Fabrique
  Je veux une préparation de mon point où chaque élément renvoie à sa note ou à son risque

  # Fournisseur d'IA remplacé par l'adaptateur simulé : jamais d'appel réel. L'écran et l'API appellent le même cas d'usage.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et sur la préparation du point, la fonction est activée
    Et sur la préparation du point, un projet "Alpha" de "camille-cp" avec 3 notes et 2 risques

  @ecran
  Scénario: CA-1 Chaque élément renvoie à sa note ou à son risque et la proposition est marquée non validée
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la préparation du point, j'ouvre l'écran du projet "Alpha"
    Et sur la préparation du point, je demande la préparation à l'écran
    Alors sur la préparation du point, l'écran affiche 5 éléments marqués "Proposition de l'IA, non validée"
    Et sur la préparation du point, chaque élément a un lien vers une des 3 notes ou un des 2 risques du projet
    Et sur la préparation du point, l'écran porte la mention "Simulation"

  @ecran @api
  Scénario: CA-1 L'écran et l'API proposent les mêmes éléments
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la préparation du point, je demande la préparation par l'API pour le projet "Alpha"
    Et sur la préparation du point, je note les textes proposés
    Et sur la préparation du point, j'ouvre l'écran du projet "Alpha"
    Et sur la préparation du point, je demande la préparation à l'écran
    Alors sur la préparation du point, les textes de l'écran sont ceux de l'API

  @ecran
  Scénario: La sélection validée garde les éléments retenus
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la préparation du point, j'ouvre l'écran du projet "Alpha"
    Et sur la préparation du point, je demande la préparation à l'écran
    Et sur la préparation du point, je retiens seulement les 2 premiers éléments et je valide
    Alors sur la préparation du point, la sélection validée compte 2 éléments
    Et sur la préparation du point, 1 appel d'IA est journalisé

  @ecran
  Scénario: Décision du PO La sélection validée est publiée dans le fil de notes, sans doublon
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la préparation du point, j'ouvre l'écran du projet "Alpha"
    Et sur la préparation du point, je demande la préparation à l'écran
    Et sur la préparation du point, je retiens seulement les 2 premiers éléments et je valide
    Alors sur la préparation du point, une note "Ordre du jour du point CP / DP" de 2 éléments est publiée dans le fil du projet "Alpha"
    Et sur la préparation du point, l'écran confirme "Ordre du jour enregistré dans le fil de notes" avec un lien vers la note
    Quand sur la préparation du point, je valide à nouveau
    Alors sur la préparation du point, le fil du projet "Alpha" compte 1 note "Ordre du jour du point CP / DP"

  @ecran @api
  Scénario: CA-3 et CA-7 L'adaptateur simulé répond seul, sans appel réel
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la préparation du point, je demande la préparation par l'API pour le projet "Alpha"
    Alors la réponse a le statut 200
    Et sur la préparation du point, la réponse est une simulation
    Et sur la préparation du point, le fournisseur est l'adaptateur simulé

  @ecran @api
  Scénario: CA-5 Fonction coupée : bouton grisé avec l'explication et réponse 503
    Soit sur la préparation du point, la fonction est coupée
    Et je suis connecté avec le profil "Dominique"
    Quand sur la préparation du point, j'ouvre l'écran du projet "Alpha"
    Alors sur la préparation du point, le bouton est grisé et l'écran explique que la fonction n'est pas activée
    Quand sur la préparation du point, je demande la préparation par l'API pour le projet "Alpha"
    Alors la réponse a le statut 503
    Et sur la préparation du point, aucun appel d'IA n'est journalisé

  @ecran @api
  Scénario: CA-5 Plafond atteint : bouton grisé avec l'explication et réponse 429
    Soit sur la préparation du point, 20 appels d'IA ont déjà été faits aujourd'hui par "dominique-dp"
    Et je suis connecté avec le profil "Dominique"
    Quand sur la préparation du point, j'ouvre l'écran du projet "Alpha"
    Alors sur la préparation du point, le bouton est grisé et l'écran annonce le plafond quotidien
    Quand sur la préparation du point, je demande la préparation par l'API pour le projet "Alpha"
    Alors la réponse a le statut 429
    Et sur la préparation du point, 20 appels d'IA sont journalisés

  @ecran
  Scénario: Aucune note ni aucun risque : état vide et aucun appel
    Soit sur la préparation du point, un projet "Vide" de "camille-cp" avec 0 notes et 0 risques
    Et je suis connecté avec le profil "Dominique"
    Quand sur la préparation du point, j'ouvre l'écran du projet "Vide"
    Et sur la préparation du point, je demande la préparation à l'écran
    Alors sur la préparation du point, l'écran dit qu'il n'y a rien à préparer
    Et sur la préparation du point, aucun appel d'IA n'est journalisé

  @ecran @api
  Scénario: CA-6 Le chef de projet responsable et l'administrateur voient le projet sans pouvoir préparer : 403
    Soit je suis connecté avec le profil "Camille"
    Quand sur la préparation du point, j'ouvre l'écran du projet "Alpha"
    Alors la réponse a le statut 403
    Quand sur la préparation du point, je demande la préparation par l'API pour le projet "Alpha"
    Alors la réponse a le statut 403
    Soit je suis connecté avec le profil "Administrateur démo"
    Quand sur la préparation du point, je demande la préparation par l'API pour le projet "Alpha"
    Alors la réponse a le statut 403
    Et sur la préparation du point, aucun appel d'IA n'est journalisé
