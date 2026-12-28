# language: fr
# Story: US-007
Fonctionnalité: Saisir le reste à faire d'un lot
  Afin que l'atterrissage soit juste
  En tant que chef de projet
  Je veux actualiser le reste à faire d'un lot, à l'écran ou par l'API

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 Saisie historisée avec auteur et date
    Soit un projet "Alpha" de "camille-cp" avec un lot et 98 j consommés
    Quand je saisis à l'écran un reste à faire de "12,5" j sur le lot du projet "Alpha"
    Alors la saisie est historisée avec l'auteur "camille-cp" et une date
    Et la fiche du projet "Alpha" affiche l'atterrissage "110,50 j"

  @ecran
  Scénario: CA-2 Historique du lot, la plus récente en premier
    Soit un projet "Alpha" de "camille-cp" avec un lot et 98 j consommés
    Quand je saisis à l'écran un reste à faire de "30" j sur le lot du projet "Alpha"
    Et je saisis à l'écran un reste à faire de "20" j sur le lot du projet "Alpha"
    Et je saisis à l'écran un reste à faire de "12,5" j sur le lot du projet "Alpha"
    Et j'affiche la fiche du projet "Alpha"
    Alors l'historique du lot affiche "12,50 j", "20,00 j", "30,00 j"
    Et 3 saisies sont conservées sans écrasement

  @ecran @api
  Scénario: CA-3 La saisie par l'API est identique à la saisie à l'écran
    Soit un projet "Alpha" de "camille-cp" avec un lot et 98 j consommés
    Quand je saisis à l'écran un reste à faire de "12.5" j sur le lot du projet "Alpha"
    Et j'appelle POST /api/v1/lots/{id}/restes-a-faire du projet "Alpha" avec "12.5" j
    Alors la réponse a le statut 201
    Et les 2 saisies enregistrées sont identiques

  @ecran @api
  Scénario: CA-4 Une valeur négative ou non numérique est refusée sur le champ
    Soit un projet "Alpha" de "camille-cp" avec un lot et 98 j consommés
    Quand je saisis à l'écran un reste à faire de "-3" j sur le lot du projet "Alpha"
    Alors le champ "jours" affiche un message d'erreur
    Quand j'appelle POST /api/v1/lots/{id}/restes-a-faire du projet "Alpha" avec "beaucoup" j
    Alors la réponse a le statut 422
    Et la réponse est au format "application/problem+json"
    Et 0 saisie est conservée sans écrasement

  @ecran @api
  Scénario: CA-5 Lot d'un projet qui n'est pas le sien
    Soit un projet "Autre" de "alex-cp" avec un lot et 10 j consommés
    Quand j'affiche la fiche du projet "Autre"
    Alors la réponse a le statut 403
    Quand j'appelle POST /api/v1/lots/{id}/restes-a-faire du projet "Autre" avec "5" j
    Alors la réponse a le statut 403
    Et 0 saisie est conservée sans écrasement
