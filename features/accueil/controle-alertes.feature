# language: fr
# Story: US-056
Fonctionnalité: Surveillance du contrôle périodique des alertes
  Afin de savoir quand les alertes affichées ne sont plus à jour
  En tant qu'administrateur
  Je veux un bandeau sur mon accueil quand le contrôle horaire ne tourne plus

  # L'horloge est figée au 16/12/2026 à 10:00 ; le seuil est de 24 h après le dernier contrôle réussi.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Administrateur démo"

  @ecran @api
  Scénario: CA-2 À 25 h le bandeau apparaît, comme l'état de l'API
    Soit sur le contrôle des alertes, le dernier contrôle réussi a fini le "2026-12-15T09:00:00+01:00"
    Quand sur le contrôle des alertes, j'ouvre l'accueil
    Alors sur le contrôle des alertes, le bandeau dit "Aucun contrôle des alertes depuis 25 h"
    Et sur le contrôle des alertes, l'API dit "true" avec "25" heures de retard

  @ecran @api
  Scénario: CA-3 À 2 h il n'y a pas de bandeau
    Soit sur le contrôle des alertes, le dernier contrôle réussi a fini le "2026-12-16T08:00:00+01:00"
    Quand sur le contrôle des alertes, j'ouvre l'accueil
    Alors sur le contrôle des alertes, aucun bandeau de retard n'est affiché
    Et sur le contrôle des alertes, l'API dit "false" avec "" heures de retard

  @ecran
  Scénario: Sans aucun contrôle le bandeau le dit sans durée inventée
    Quand sur le contrôle des alertes, j'ouvre l'accueil
    Alors sur le contrôle des alertes, le bandeau dit "Aucun contrôle des alertes enregistré"
