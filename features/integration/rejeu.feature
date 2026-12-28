# language: fr
# Story: US-005
Fonctionnalité: Rejouer un import sans créer de doublon
  Afin de corriger une erreur sans fausser les chiffres
  En tant qu'administrateur
  Je veux rejouer un import déjà chargé ou corrigé

  Contexte:
    Soit les profils de démonstration chargés
    Et la source "csv_everwin" existe
    Et le référentiel de clients, collaborateurs, projets et lots est chargé
    Et le dossier des fichiers déposés est vide

  @api
  Scénario: CA-1 Rejeu à l'identique : rien n'est écrit et le lot est marqué déjà appliqué
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 10 lignes de temps au format commun
    Et je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Et je note la version de chaque temps
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Alors la réponse a le statut 202
    Et l'import est au statut "deja_applique"
    Et 10 temps sont enregistrés
    Et 1 import est enregistré
    Et aucun temps n'a été réécrit

  @api
  Scénario: CA-2 Lot corrigé : seules les 2 lignes modifiées sont mises à jour
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 10 lignes de temps au format commun
    Et je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Et je note la version de chaque temps
    Et un lot corrigé de 10 lignes de temps dont les lignes 2 et 7 ont "0.75" jours
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Alors l'import est au statut "applique"
    Et 10 temps sont enregistrés
    Et 2 temps ont été réécrits

  @api
  Scénario: CA-3 Rejeu après correspondance : les lignes reliées sont ajoutées sans dupliquer les autres
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 5 lignes de temps dont la ligne 5 cite le collaborateur "C999"
    Et je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Et 4 temps sont enregistrés
    Et la clé "C999" de type "collaborateurs" est reliée au collaborateur "C001"
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Alors l'import est au statut "applique"
    Et 5 temps sont enregistrés
    Et 1 import est enregistré
    Et l'anomalie de la ligne 5 est résolue

  @api @ecran
  Scénario: CA-4 Un second import pour la même source est refusé (409)
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 10 lignes de temps au format commun
    Et je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Et un fichier CSV de 5 lignes de temps au format commun
    Quand je dépose ce fichier de type "temps" pour la source "csv_everwin" par l'API
    Alors la réponse a le statut 409
    Et la réponse est au format "application/problem+json"
    Et le détail de la réponse contient "en cours"
    Et 1 import est enregistré

  @api
  Scénario: CA-5 Une erreur de base de données au milieu d'un paquet annule tout l'import
    Soit l'environnement "test"
    Et j'ouvre une session API avec le profil "admin"
    Et un fichier CSV de 600 lignes de clients dont la ligne 600 a une clé de plus de 100 caractères
    Quand je dépose ce fichier de type "clients" pour la source "csv_everwin" par l'API
    Et le worker traite la file
    Alors l'import est au statut "rejete"
    # Le référentiel du contexte contient déjà 1 client : aucune ligne du fichier n'a été gardée.
    Et 1 client est enregistré
    Et aucune anomalie n'est enregistrée
