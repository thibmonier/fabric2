# language: fr
# Story: US-015
Fonctionnalité: Demander un arbitrage et y répondre
  Afin d'obtenir une décision datée
  En tant que chef de projet
  Je veux demander un arbitrage au directeur, qui y répond depuis son accueil

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"
    Et sur l'arbitrage, un projet "Alpha" de "camille-cp"

  @ecran
  Scénario: CA-1 Une demande complète est ouverte et le directeur la voit sur son accueil
    Quand sur l'arbitrage, j'envoie à l'écran la demande "Réduire ou prolonger ?" avec les options "Réduire" et "Prolonger" pour le "05/02/2037"
    Alors sur l'arbitrage, la demande est enregistrée "ouverte"
    Quand je suis connecté avec le profil "Dominique"
    Et sur l'arbitrage, j'ouvre l'accueil
    Alors sur l'arbitrage, l'accueil liste la demande "Réduire ou prolonger ?" du projet "Alpha"

  @ecran
  Scénario: CA-2 Le directeur tranche : réponse, auteur et date
    Soit sur l'arbitrage, une demande ouverte "Réduire ou prolonger ?" pour le "05/02/2037"
    Quand je suis connecté avec le profil "Dominique"
    Et sur l'arbitrage, j'ouvre l'accueil
    Et sur l'arbitrage, je réponds à l'écran l'option 2 avec "Après la recette"
    Alors sur l'arbitrage, la demande est "tranchee" avec l'option 2, la réponse "Après la recette", l'auteur "dominique-dp" et une date

  @ecran
  Scénario: CA-3 Une demande dont l'échéance est dépassée reste ouverte et est signalée en retard
    Soit sur l'arbitrage, une demande ouverte "Déjà en retard ?" pour le "14/01/2020"
    Quand je suis connecté avec le profil "Dominique"
    Et sur l'arbitrage, j'ouvre l'accueil
    Alors sur l'arbitrage, l'accueil signale la demande "Déjà en retard ?" en retard
    Et sur l'arbitrage, la demande est enregistrée "ouverte"

  @ecran @api
  Scénario: CA-4 Une demande incomplète est refusée avec un message par champ (écran et API 422)
    Quand sur l'arbitrage, j'envoie à l'écran la demande "" avec les options "Réduire" et "" pour le ""
    Alors sur l'arbitrage, les champs "cause", "options" et "echeance" affichent un message
    Et sur l'arbitrage, aucune demande n'est enregistrée
    Quand sur l'arbitrage, j'appelle l'API pour demander une demande sans cause ni échéance
    Alors la réponse a le statut 422

  @ecran @api
  Scénario: CA-5 Un chef de projet ne peut pas répondre (403 à l'écran et dans l'API)
    Soit sur l'arbitrage, une demande ouverte "Réduire ou prolonger ?" pour le "05/02/2037"
    Quand je suis connecté avec le profil "Dominique"
    Et sur l'arbitrage, j'ouvre l'accueil
    Et je suis connecté avec le profil "Camille"
    Et sur l'arbitrage, je réponds à l'écran l'option 1 avec ""
    Alors la réponse a le statut 403
    Quand sur l'arbitrage, j'appelle l'API pour répondre l'option 1
    Alors la réponse a le statut 403
    Et sur l'arbitrage, la demande est enregistrée "ouverte"

  @ecran @api
  Scénario: La demande par l'API est identique à la demande à l'écran
    Quand sur l'arbitrage, j'envoie à l'écran la demande "Réduire ou prolonger ?" avec les options "Réduire" et "Prolonger" pour le "05/02/2037"
    Et sur l'arbitrage, j'appelle l'API pour demander "Réduire ou prolonger ?" avec les options "Réduire" et "Prolonger" pour le "2037-02-05"
    Alors la réponse a le statut 201
    Et sur l'arbitrage, les 2 demandes enregistrées sont identiques
