# language: fr
# Story: US-036
Fonctionnalité: Connexion, accueil de l'administration, imports et correspondances dans la charte
  Afin de travailler dans la même charte que le reste de l'application
  En tant qu'administrateur
  Je veux des écrans d'administration conformes aux maquettes

  # CA-3 (import rejeté : badge « Rejeté » avec texte et icône) : tests/Integration/Integration/EcransAnnexesTest.php
  # (testUnImportRejeteAffichePartoutUnBadgeAvecTexteEtIcone) : Behat n'a pas de moyen de rejeter un import sans fichier corrompu.
  # CA-4 (fidélité) : revue côte à côte, écarts listés dans la fiche US-036.

  Contexte:
    Soit les profils de démonstration chargés
    Et la source "csv_everwin" existe
    Et le référentiel de clients, collaborateurs, projets et lots est chargé
    Et le dossier des fichiers déposés est vide
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Dépôt et suivi avec les composants de la charte
    Soit je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 10 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Et le worker traite la file
    Et j'ouvre l'écran "/imports"
    Alors l'écran Imports présente le dépôt et le tableau de suivi de la charte
    Et chaque statut de la liste des imports porte une icône et un texte

  @ecran
  Scénario: CA-2 Le suivi est un cadre Turbo
    Soit je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 10 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Et j'ouvre le suivi de l'import à l'écran
    Alors le suivi est contenu dans le cadre Turbo "suivi-import"
    Et le cadre de suivi se rafraîchit seul tant que l'import est en cours

  @ecran
  Scénario: CA-2 Le cadre ne se rafraîchit plus une fois l'import terminé
    Soit je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 10 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Et le worker traite la file
    Et j'ouvre le suivi de l'import à l'écran
    Alors le cadre de suivi ne se rafraîchit plus

  @ecran
  Scénario: Accueil de l'administration et connexion
    Quand j'appelle "GET" "/connexion"
    Alors la page de connexion liste les profils avec avatar, rôle et « Continuer »
    Quand je choisis le profil "Administrateur démo" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors l'accueil de l'administration montre ses indicateurs et ses accès aux imports et aux correspondances
