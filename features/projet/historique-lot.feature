# language: fr
# Story: US-034
Fonctionnalité: Historique du reste à faire par lot
  Afin de comprendre l'évolution de mon reste à faire
  En tant que chef de projet
  Je veux consulter l'historique des saisies d'un lot

  # CA-3 (fidélité, thèmes clair et sombre) : comparaison côte à côte, écarts listés dans la fiche US-034 ;
  # axe-core : Tools/axe-audit.mjs (README, section « Accessibilité »).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 Choisir un lot recharge seulement le cadre d'historique
    Soit un projet "Alpha" de "camille-cp" avec les lots "Développement", "Reprise" et "Recette"
    Et le lot "Recette" du projet "Alpha" a un reste à faire de "28" j le "2026-01-11"
    Et le lot "Recette" du projet "Alpha" a un reste à faire de "42,5" j le "2026-01-18"
    Quand j'affiche la fiche du projet "Alpha"
    Alors le sélecteur de lot est un groupe radio avec les lots "Développement", "Recette" et "Reprise"
    Quand je choisis le lot "Recette" dans le sélecteur
    Alors seul le cadre d'historique est renvoyé
    Et l'historique affiche les lignes "18/01/2026 | Non ventilé | 42,50 j | Camille", "11/01/2026 | Non ventilé | 28,00 j | Camille"
    Et le lot "Recette" est coché dans le sélecteur

  @ecran
  Scénario: CA-2 La seconde saisie du même jour indique la valeur qu'elle remplace
    Soit un projet "Alpha" de "camille-cp" avec les lots "Développement", "Reprise" et "Recette"
    Et le lot "Recette" du projet "Alpha" a un reste à faire de "28" j le "2026-01-18"
    Et le lot "Recette" du projet "Alpha" a un reste à faire de "42,5" j le "2026-01-18"
    Quand je choisis le lot "Recette" dans le sélecteur de la fiche du projet "Alpha"
    Alors la première ligne de l'historique indique "remplace 28,00 j, saisi le même jour"

  @ecran @api
  Scénario: Un lot d'un projet qui n'est pas le sien
    Soit un projet "Autre" de "alex-cp" avec les lots "A", "B" et "C"
    Quand je choisis le lot "A" dans le sélecteur de la fiche du projet "Autre"
    Alors la réponse a le statut 404
