# language: fr
# Story: US-031
Fonctionnalité: Liste des projets conforme à la maquette, triée par dérive
  Afin de repérer d'abord les projets qui dérivent
  En tant que chef de projet
  Je veux voir mes projets avec vendu, consommé, reste, atterrissage, dérive et marge finale

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  # Santé, 8 semaines et prochain jalon sont des états vides justifiés (US-012, US-013).

  @ecran @api
  Scénario: CA-1 Quatre projets triés par dérive décroissante, client en sous-ligne
    Soit je suis connecté avec le profil "Camille"
    Et le projet "Delta" de "camille-cp" vendu 100 j, 10 j consommés, sans reste à faire
    Et le projet "Charlie" de "camille-cp" vendu 100 j, 40 j consommés, 55 j de reste à faire
    Et le projet "Bravo" de "camille-cp" vendu 100 j, 50 j consommés, 55 j de reste à faire
    Et le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés, 50 j de reste à faire
    Quand j'ouvre la liste des projets à l'écran
    Alors les projets s'affichent dans l'ordre "Alpha, Bravo, Charlie, Delta"
    Et la colonne "Dérive" est triée en ordre "descending"
    Et le projet "Alpha" a pour client "Client de test"
    Et la dérive du projet "Alpha" est "+10,00 %"
    Et la dérive du projet "Charlie" est "−5,00 %"
    Et l'API liste les projets dans l'ordre "Alpha, Bravo, Charlie, Delta"

  @ecran
  Scénario: CA-2 La dérive non calculable est en dernier et sans couleur, dans les deux sens
    Soit je suis connecté avec le profil "Camille"
    Et le projet "Delta" de "camille-cp" vendu 100 j, 10 j consommés, sans reste à faire
    Et le projet "Charlie" de "camille-cp" vendu 100 j, 40 j consommés, 55 j de reste à faire
    Et le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés, 50 j de reste à faire
    Quand j'ouvre la liste des projets triée par dérive croissante
    Alors les projets s'affichent dans l'ordre "Charlie, Alpha, Delta"
    Et la colonne "Dérive" est triée en ordre "ascending"
    Et la dérive du projet "Delta" est "non calculable"
    Et la dérive du projet "Delta" n'a aucune couleur

  @ecran
  Scénario: CA-3 Une recherche sans résultat le dit
    Soit je suis connecté avec le profil "Camille"
    Et le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés, 50 j de reste à faire
    Quand je cherche "zéphyr" dans la liste des projets
    Alors la liste dit "Aucun projet ne correspond à « zéphyr »"

  @ecran
  Scénario: CA-3 bis La recherche garde les projets dont le nom correspond
    Soit je suis connecté avec le profil "Camille"
    Et le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés, 50 j de reste à faire
    Et le projet "Bravo" de "camille-cp" vendu 100 j, 50 j consommés, 55 j de reste à faire
    Quand je cherche "brav" dans la liste des projets
    Alors les projets s'affichent dans l'ordre "Bravo"

  @ecran
  Scénario: CA-4 Une marge masquée montre le motif et aucun chiffre
    Soit je suis connecté avec le profil "Camille"
    Et le projet "Alpha" de "camille-cp" valorisé à 2 personnes
    Quand j'ouvre la liste des projets à l'écran
    Alors la marge du projet "Alpha" montre le motif de masquage sans chiffre
