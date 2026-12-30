# language: fr
# Story: US-017
Fonctionnalité: Accueil du chef de projet : alertes classées et expliquées
  Afin de savoir en premier ce qui demande mon attention
  En tant que chef de projet
  Je veux mes alertes les plus graves en tête d'accueil, avec leur explication

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"
    Et sur les alertes, le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés et 30 j de reste à faire
    Et sur les alertes, le projet "Bravo" de "camille-cp" vendu 100 j, 60 j consommés et 30 j de reste à faire

  @ecran
  Scénario: CA-1 Huit alertes : cinq visibles, classées, avec le lien vers la liste complète
    Soit sur les alertes, 8 alertes ouvertes réparties sur les projets "Alpha" et "Bravo"
    Quand sur les alertes, j'ouvre l'accueil
    Alors sur les alertes, l'accueil dit "8 alertes sur vos 2 projets"
    Et sur les alertes, l'accueil montre 5 alertes triées par gravité puis ancienneté
    Et sur les alertes, l'accueil propose le lien vers les 8 alertes

  @ecran
  Scénario: CA-2 Une alerte s'ouvre avec sa règle, sa valeur, son seuil et le lien vers l'action
    Soit sur les alertes, une alerte de dérive ouverte sur le projet "Alpha"
    Quand sur les alertes, j'ouvre le détail de l'alerte
    Alors sur les alertes, le détail dit la règle "Dérive du budget", la valeur "+12,50 %", le seuil "Critique à 10 %" et propose "Revoir le reste à faire"

  @ecran
  Scénario: CA-3 Sans alerte, l'accueil dit « Aucune alerte »
    Quand sur les alertes, j'ouvre l'accueil
    Alors sur les alertes, l'accueil dit "Aucune alerte sur vos 2 projets"
    Et sur les alertes, la section des alertes dit "Aucune alerte"

  @ecran
  Scénario: La liste complète affiche toutes les alertes ouvertes
    Soit sur les alertes, 8 alertes ouvertes réparties sur les projets "Alpha" et "Bravo"
    Quand sur les alertes, j'ouvre la liste des alertes
    Alors sur les alertes, la liste des alertes affiche 8 alertes ouvertes

  @api
  Scénario: CA-5 L'alerte d'un autre chef de projet est introuvable (404, pour ne pas révéler son existence)
    Quand sur les alertes, j'appelle l'API sur l'alerte du projet "Zeta" de "alex-cp"
    Alors sur les alertes, la réponse de l'API est refusée avec le statut 404
