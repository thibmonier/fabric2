# language: fr
# Story: US-007, US-033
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
    Et j'appelle l'API de saisie du reste à faire du projet "Alpha" avec "12.5" j
    Alors la réponse a le statut 201
    Et les 2 saisies enregistrées sont identiques

  @ecran @api
  Scénario: CA-4 Une valeur négative ou non numérique est refusée sur le champ
    Soit un projet "Alpha" de "camille-cp" avec un lot et 98 j consommés
    Quand je saisis à l'écran un reste à faire de "-3" j sur le lot du projet "Alpha"
    Alors le champ du lot "Lot unique" affiche un message d'erreur
    Quand j'appelle l'API de saisie du reste à faire du projet "Alpha" avec "beaucoup" j
    Alors la réponse a le statut 422
    Et la réponse est au format "application/problem+json"
    Et 0 saisie est conservée sans écrasement

  @ecran @api
  Scénario: CA-5 Lot d'un projet qui n'est pas le sien
    Soit un projet "Autre" de "alex-cp" avec un lot et 10 j consommés
    Quand j'affiche la fiche du projet "Autre"
    Alors la réponse a le statut 403
    Quand j'appelle l'API de saisie du reste à faire du projet "Autre" avec "5" j
    Alors la réponse a le statut 403
    Et 0 saisie est conservée sans écrasement

  # US-033 : un seul tableau pour tous les lots (CA-4, fidélité : comparaison côte à côte, écarts listés dans la fiche US-033).

  @ecran
  Scénario: US-033 CA-1 Un tableau montre dernière saisie, valeur enregistrée, champ et bouton désactivé par lot
    Soit un projet "Alpha" de "camille-cp" avec les lots "Développement", "Reprise" et "Recette"
    Et le lot "Recette" du projet "Alpha" a un reste à faire de "28" j
    Quand j'affiche la fiche du projet "Alpha"
    Alors le tableau de saisie montre 3 lots, chacun avec sa dernière saisie, sa valeur enregistrée et un champ
    Et les 3 boutons « Enregistrer » sont désactivés

  @ecran
  Scénario: US-033 CA-2 Enregistrer une ligne : bandeau, total retenu et cartes KPI mis à jour sans rechargement
    Soit un projet "Alpha" de "camille-cp" avec les lots "Développement", "Reprise" et "Recette"
    Et le lot "Développement" du projet "Alpha" a un reste à faire de "84" j
    Et le lot "Reprise" du projet "Alpha" a un reste à faire de "34" j
    Et le lot "Recette" du projet "Alpha" a un reste à faire de "28" j
    Quand je saisis à l'écran "42,5" j dans le champ du lot "Recette" du projet "Alpha"
    Alors le bandeau annonce "Enregistré."
    Et le total retenu est "160,50 j"
    Et les cartes KPI sont rafraîchies sans rechargement et affichent l'atterrissage "258,50 j"
    Et 4 saisies sont conservées sans écrasement

  @ecran
  Scénario: US-033 CA-3 Une valeur invalide est liée au champ et rien n'est enregistré
    Soit un projet "Alpha" de "camille-cp" avec les lots "Développement", "Reprise" et "Recette"
    Quand je saisis à l'écran "-3" j dans le champ du lot "Reprise" du projet "Alpha"
    Alors le champ du lot "Reprise" affiche un message d'erreur
    Et 0 saisie est conservée sans écrasement
