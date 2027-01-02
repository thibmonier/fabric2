# language: fr
# Story: US-014
Fonctionnalité: Fil de notes partagé entre le chef de projet et le directeur
  Afin de garder les décisions
  En tant que chef de projet
  Je veux publier, rechercher et filtrer des notes sur la fiche de mon projet

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"
    Et un projet "Alpha" de "camille-cp" pour le fil de notes

  @ecran
  Scénario: CA-1 Une décision est datée, attribuée et classée
    Quand sur le fil de notes, je publie à l'écran une "decision" "Recette maintenue au 05/02"
    Alors sur le fil de notes, la première note est une "decision" de "Camille" datée du jour
    Et sur le fil de notes, le contenu n'apparaît dans aucun journal

  @ecran
  Scénario: CA-2 La recherche ne liste que les notes contenant le mot
    Soit sur le fil de notes, 18 notes de constat
    Et sur le fil de notes, une "note" "La recette usager est décalée"
    Quand sur le fil de notes, je cherche "recette"
    Alors sur le fil de notes, seules les notes suivantes sont listées : "La recette usager est décalée"

  @ecran
  Scénario: CA-3 Le filtre par type ne liste que ce type
    Soit sur le fil de notes, une "note" "Constat"
    Et sur le fil de notes, une "action" "Livrer le plan"
    Et sur le fil de notes, une "decision" "Choix"
    Quand sur le fil de notes, je filtre sur "action"
    Alors sur le fil de notes, seules les notes suivantes sont listées : "Livrer le plan"

  @ecran @api
  Scénario: CA-4 Une note vide est refusée à l'écran et par l'API (422)
    Quand sur le fil de notes, je publie à l'écran une "note" ""
    Alors sur le fil de notes, le champ contenu affiche un message et rien n'est enregistré
    Quand sur le fil de notes, j'appelle l'API pour publier une "note" ""
    Alors la réponse a le statut 422

  @ecran @api
  Scénario: CA-5 Le projet d'un autre chef de projet répond 404 à l'écran et dans l'API
    Soit un projet "Bravo" de "alex-cp" pour le fil de notes
    Quand sur le fil de notes, j'ouvre la fiche du projet "Bravo"
    Alors la réponse a le statut 404
    Quand sur le fil de notes, j'appelle l'API pour publier une "note" "Intrusion" sur le projet "Bravo"
    Alors la réponse a le statut 404

  @ecran @api
  Scénario: La publication par l'API est identique à la publication à l'écran
    Quand sur le fil de notes, je publie à l'écran une "decision" "Maintenu"
    Et sur le fil de notes, j'appelle l'API pour publier une "decision" "Maintenu"
    Alors la réponse a le statut 201
    Et sur le fil de notes, les 2 notes enregistrées sont identiques
