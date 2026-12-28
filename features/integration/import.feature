# language: fr
# Story: US-002
Fonctionnalité: Import CSV au format commun (projets et temps)
  Afin d'alimenter le prototype sans API
  En tant qu'administrateur
  Je veux déposer un fichier CSV au format commun et suivre son import

  # CA-2 (même résultat qu'un connecteur) est vérifié par tests/Integration/Integration/ImportDonneesTest.php
  # (testLeMemeLotParLeCsvEtParUnAdaptateurDeTestDonneLesMemesDonnees) : Behat n'a pas d'adaptateur à substituer.

  Contexte:
    Soit les profils de démonstration chargés
    Et la source "csv_everwin" existe
    Et le référentiel de clients, collaborateurs, projets et lots est chargé
    Et le dossier des fichiers déposés est vide

  @api
  Scénario: CA-1 Import de 1 000 lignes de temps par l'API
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 1000 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Alors la réponse a le statut 202
    Et l'import est au statut "recu"
    Et 0 temps sont enregistrés
    Quand le worker traite la file
    Alors l'import est au statut "applique"
    Et 1000 temps sont enregistrés
    Et le fichier déposé est supprimé

  @ecran
  Scénario: CA-1 Import de 1 000 lignes de temps par l'écran
    Soit l'environnement "test"
    Et je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 1000 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Alors je suis redirigé vers le suivi de l'import
    Quand le worker traite la file
    Et j'ouvre le suivi de l'import à l'écran
    Alors le suivi affiche le statut "Appliqué"
    Et le suivi affiche 1000 lignes
    Et 1000 temps sont enregistrés

  @ecran
  Scénario: CA-3 Suivi d'un import en cours à l'écran
    Soit l'environnement "test"
    Et je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV de 10 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Et j'ouvre le suivi de l'import à l'écran
    Alors le suivi affiche le statut "Reçu, en attente de traitement"
    Et le suivi affiche 0 lignes
    Et le suivi propose d'actualiser

  @ecran @api
  Scénario: CA-3 Suivi d'un import terminé avec ses anomalies
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 3 lignes de temps dont la ligne 3 a -1 jours
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Et j'ouvre le suivi de l'import à l'écran
    Alors le suivi affiche le statut "Appliqué"
    Et le suivi affiche 3 lignes
    Et le suivi affiche l'anomalie de la ligne 3 de type "Valeur"
    Quand je consulte le suivi de l'import par l'API
    Alors la réponse a le statut 200
    Et la réponse JSON contient "statut" égal à "applique"
    Et la réponse JSON contient "nombreAnomalies" égal à "1"

  @api
  Scénario: CA-4 Fichier sans les en-têtes attendus
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV sans les en-têtes attendus
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Alors la réponse a le statut 422
    Et la réponse est au format "application/problem+json"
    Et le détail de la réponse contient "En-têtes manquants"
    Et rien n'est écrit

  @api
  Scénario: CA-4 Fichier de plus de 10 Mo
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de plus de 10 Mo
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Alors la réponse a le statut 422
    Et le détail de la réponse contient "10 Mo"
    Et rien n'est écrit

  @ecran
  Scénario: CA-4 Fichier invalide déposé à l'écran
    Soit l'environnement "test"
    Et je suis connecté avec le profil "Administrateur démo"
    Et un fichier CSV sans les en-têtes attendus
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'écran
    Alors la réponse a le statut 422
    Et l'écran affiche le message d'erreur "En-têtes manquants"
    Et rien n'est écrit

  @api
  Scénario: CA-5 Ligne aux jours négatifs
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 3 lignes de temps dont la ligne 3 a -1 jours
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Alors l'import est au statut "applique"
    Et 2 temps sont enregistrés
    Et 1 anomalie de type "valeur" est enregistrée pour la ligne 3

  @ecran @api
  Scénario: Seul l'administrateur importe, à l'écran comme par l'API
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "camille-cp"
    Et un fichier CSV de 3 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Alors la réponse a le statut 403
    Et la réponse est au format "application/problem+json"
    Quand j'appelle "GET" "/imports"
    Alors la réponse a le statut 403
    Et rien n'est écrit

  @api
  Scénario: Sans session, l'API d'import répond 401
    Soit l'environnement "test"
    Quand j'appelle "GET" "/api/v1/imports/inconnu"
    Alors la réponse a le statut 401
    Et la réponse est au format "application/problem+json"
