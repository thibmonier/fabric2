# language: fr
# Story: US-004
Fonctionnalité: Correspondance des identifiants et traitement des anomalies
  Afin de rapprocher les sources
  En tant qu'administrateur
  Je veux relier les identifiants d'une personne, d'un client ou d'un projet entre outils

  Contexte:
    Soit les profils de démonstration chargés
    Et la source "csv_everwin" existe
    Et le référentiel de clients, collaborateurs, projets et lots est chargé
    Et le dossier des fichiers déposés est vide

  @api
  Scénario: CA-1 Un code collaborateur inconnu est signalé et la ligne n'est pas appliquée
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 3 lignes de temps dont la ligne 3 cite le collaborateur "C999"
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Alors l'import est au statut "applique"
    Et 2 temps sont enregistrés
    Et 1 anomalie de type "identifiant_inconnu" est enregistrée pour la ligne 3

  @api @ecran
  Scénario: CA-2 Relier la clé puis rejouer applique la ligne et résout l'anomalie
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 3 lignes de temps dont la ligne 3 cite le collaborateur "C999"
    Et je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Quand je relie la clé "C999" de type "collaborateurs" au collaborateur "C001" par l'API
    Alors la réponse a le statut 200
    Quand je rejoue l'import
    Et le worker traite la file
    Alors l'import est au statut "applique"
    Et 3 temps sont enregistrés
    Et l'anomalie de la ligne 3 est résolue
    Quand j'ouvre le suivi de l'import à l'écran
    Alors le suivi affiche l'anomalie de la ligne 3 de type "Identifiant inconnu"
    Et le suivi indique 0 anomalie ouverte

  @api
  Scénario: CA-3 Une correspondance déjà enregistrée relie la ligne sans anomalie
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et la clé "C999" de type "collaborateurs" est reliée au collaborateur "C001"
    Et un fichier CSV de 3 lignes de temps dont la ligne 3 cite le collaborateur "C999"
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Alors l'import est au statut "applique"
    Et 3 temps sont enregistrés
    Et aucune anomalie n'est enregistrée

  @api @ecran
  Scénario: CA-4 Une correspondance vers un objet inexistant est refusée (422)
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Quand je relie la clé "C999" de type "collaborateurs" à un objet inexistant par l'API
    Alors la réponse a le statut 422
    Et la réponse est au format "application/problem+json"
    Et aucune correspondance n'est enregistrée
    Quand je relie la clé "C999" de type "collaborateurs" à un objet inexistant par l'écran
    Alors la réponse a le statut 422
    Et l'écran affiche le message d'erreur "Aucun objet"
    Et aucune correspondance n'est enregistrée

  @api @ecran
  Scénario: CA-5 Le chef de projet est refusé à l'écran et dans l'API
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "camille-cp"
    Quand j'appelle "GET" "/correspondances"
    Alors la réponse a le statut 403
    Quand j'appelle "GET" "/api/v1/correspondances"
    Alors la réponse a le statut 403
    Et la réponse est au format "application/problem+json"
    Et aucune correspondance n'est enregistrée
