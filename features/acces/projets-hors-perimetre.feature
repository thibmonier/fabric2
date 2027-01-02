# language: fr
# Story: US-065
Fonctionnalité: Un projet hors périmètre répond comme s'il n'existait pas
  Afin de ne rien apprendre de l'existence des projets des autres
  En tant que chef de projet
  Je veux que les écrans et l'API d'un projet qui n'est pas le mien répondent 404

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et sur l'accès projet, un projet "Beta" de "autre-cp"

  @ecran
  Scénario: CA-1 Fiche et sous-écrans répondent 404 sans nom de projet
    Quand je suis connecté avec le profil "Camille"
    Et sur l'accès projet, j'ouvre la fiche, le staffing, le reste à faire, les notes, l'échéancier et l'arbitrage de "Beta"
    Alors sur l'accès projet, les 6 écrans répondent 404 sans le nom du projet

  @api
  Scénario: CA-2 L'API répond la même 404 qu'un identifiant inexistant
    Quand je suis connecté avec le profil "Camille"
    Et sur l'accès projet, j'appelle en lecture l'API du projet "Beta" et ses ressources
    Alors sur l'accès projet, toutes les réponses sont identiques à celles d'un identifiant inexistant

  @api
  Scénario: CA-3 Aucune écriture hors périmètre
    Quand je suis connecté avec le profil "Camille"
    Et sur l'accès projet, je tente de saisir un reste à faire, d'ajouter une note et de demander un arbitrage sur "Beta"
    Alors sur l'accès projet, les 3 écritures répondent 404
    Et sur l'accès projet, aucune donnée n'est écrite

  @ecran @api
  Scénario: CA-4 Le directeur lit la fiche
    Quand je suis connecté avec le profil "Dominique"
    Et sur l'accès projet, j'ouvre la fiche du projet "Beta"
    Alors la réponse a le statut 200

  @ecran @api
  Scénario: CA-4 Décision du PO du 02/01/2027 : l'administrateur lit la fiche et n'écrit jamais
    Quand je suis connecté avec le profil "Administrateur démo"
    Et sur l'accès projet, j'ouvre la fiche, le staffing, le reste à faire, les notes, l'échéancier et l'arbitrage de "Beta"
    Alors sur l'accès projet, les 6 écrans répondent 200
    Quand sur l'accès projet, je tente de saisir un reste à faire, d'ajouter une note et de demander un arbitrage sur "Beta"
    Alors sur l'accès projet, les 3 écritures répondent 403
    Et sur l'accès projet, aucune donnée n'est écrite

  @ecran
  Scénario: CA-5 Le projet n'apparaît ni dans la liste ni dans la liste
    Quand je suis connecté avec le profil "Camille"
    Et sur l'accès projet, j'ouvre la liste des projets
    Alors sur l'accès projet, la réponse ne mentionne pas le projet "Beta"
