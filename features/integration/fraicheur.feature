# language: fr
# Story: US-023
Fonctionnalité: Fraîcheur des données par source
  Afin de juger les chiffres
  En tant que directeur de projets
  Je veux la date du dernier import de chaque source sur les écrans de chiffres

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  Scénario: CA-1 et CA-2 La date de chaque source est visible sur l'accueil
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "yesterday 06:00"
    Et sur la fraîcheur, la source "Float" a un import "applique" "-1 hour"
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, la mention dit "Everwin :"
    Et sur la fraîcheur, la mention dit "Float :"
    Et sur la fraîcheur, la mention ne dit pas "ancienne"

  Scénario: CA-4 Une source jamais importée dit « aucun import » à la place de la date
    Soit je suis connecté avec le profil "Camille"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Quand sur la fraîcheur, j'ouvre "/projets"
    Alors sur la fraîcheur, la mention dit "Float : aucun import"

  Scénario: CA-5 Un import rejeté n'avance pas la date affichée
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" a un import "applique" "-3 days"
    Et sur la fraîcheur, la source "Float" a un import "rejete" "-1 hour"
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, la mention dit "Float : 13/12 10:00"
    # US-068 : un dernier import rejeté rend la source indisponible ; la date gardée reste celle du dernier import appliqué.
    Et sur la fraîcheur, la mention dit "Source indisponible"

  Scénario: Une source ancienne le dit en toutes lettres sur le détail d'un chiffre
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" a un import "applique" "-4 days"
    Quand sur la fraîcheur, j'ouvre "/bu/chiffres/tace"
    Alors sur la fraîcheur, la mention dit "ancienne (4 jours)"

  @api
  Scénario: CA-3 L'API donne les mêmes dates que l'écran
    Soit je suis connecté avec le profil "Camille"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "2027-01-14 06:00"
    Quand sur la fraîcheur, j'appelle l'API
    Alors sur la fraîcheur, l'API donne pour "Everwin" la date du "2027-01-14"
