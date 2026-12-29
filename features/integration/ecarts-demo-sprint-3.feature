# language: fr
# Story: US-038
Fonctionnalité: Écarts de la démonstration du sprint 3
  Afin de ne plus voir d'écart entre les maquettes et l'application
  En tant qu'utilisateur de l'application
  Je veux des écrans imports, correspondances, en-tête, liste et accueil administrateur conformes

  # Comparaison navigateur côte à côte avec les maquettes : écarts listés dans la fiche US-038.

  Contexte:
    Soit les profils de démonstration chargés
    Et la source "csv_everwin" existe
    Et le référentiel de clients, collaborateurs, projets et lots est chargé
    Et le dossier des fichiers déposés est vide
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Imports conformes
    Soit je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 3 lignes de temps dont la ligne 3 cite le collaborateur "C999"
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Et le worker traite la file
    Et j'ouvre l'écran "/imports"
    Alors sur l'écran Imports, le champ fichier est un bouton "Parcourir" et le lot "depot.csv" est listé dans la colonne « Fichier »

  @ecran
  Scénario: CA-2 Correspondances conformes
    Soit je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 3 lignes de temps dont la ligne 3 cite le collaborateur "C999"
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Et le worker traite la file
    Et j'ouvre l'écran "/correspondances"
    Alors sur l'écran Correspondances, l'identifiant inconnu "C999" est listé avec « Rattacher » et son aide n'est pas dans le libellé

  @ecran
  Scénario: CA-3 L'en-tête indique l'heure du dernier import et l'administrateur n'a pas la recherche
    Soit je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 3 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Et le worker traite la file
    Et j'ouvre l'écran "/accueil"
    Alors sur l'en-tête, la mention de fraîcheur indique l'heure du dernier import
    Et sur l'en-tête, la recherche de projets est "absente"

  @ecran
  Scénario: CA-3 Le chef de projet garde la recherche de projets
    Soit je suis connecté avec le profil "Camille"
    Quand j'ouvre l'écran "/accueil"
    Alors sur l'en-tête, la recherche de projets est "présente"

  @ecran
  Scénario: CA-5 L'accueil administrateur montre les identifiants à rattacher
    Soit je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 3 lignes de temps dont la ligne 3 cite le collaborateur "C999"
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Et le worker traite la file
    Et j'ouvre l'écran "/accueil"
    Alors sur l'accueil administrateur, « Identifiants à rattacher » porte un badge de statut et les boutons une flèche
