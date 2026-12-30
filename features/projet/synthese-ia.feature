# language: fr
# Story: US-025
Fonctionnalité: Proposition de synthèse du point hebdomadaire
  Afin de gagner du temps sur mon point
  En tant que chef de projet
  Je veux une proposition de synthèse que je relis avant de la publier

  # Fournisseur d'IA remplacé par l'adaptateur simulé : jamais d'appel réel. Le texte qu'il aurait envoyé est gardé et vérifié.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"
    Et sur la synthèse du point, la fonction est activée
    Et sur la synthèse du point, un projet "Alpha" de "camille-cp"

  @ecran
  Scénario: CA-1 La proposition est marquée « à relire » et rien n'est enregistré
    Quand sur la synthèse du point, j'ouvre l'écran du projet "Alpha"
    Et sur la synthèse du point, je demande la synthèse à l'écran
    Alors sur la synthèse du point, l'écran affiche une proposition marquée "Proposition générée, à relire"
    Et sur la synthèse du point, le projet "Alpha" compte 0 point et 1 appel d'IA

  @api
  Scénario: CA-1 Par l'API, la proposition est marquée « à valider »
    Quand sur la synthèse du point, je demande la synthèse par l'API pour le projet "Alpha"
    Alors la réponse a le statut 200
    Et sur la synthèse du point, la réponse est une proposition "Proposition, à valider"
    Et sur la synthèse du point, le projet "Alpha" compte 0 point et 1 appel d'IA

  @ecran @api
  Scénario: CA-1 L'écran et l'API proposent le même texte pour le même point
    Quand sur la synthèse du point, je demande la synthèse par l'API pour le projet "Alpha"
    Et sur la synthèse du point, je note le texte proposé
    Et sur la synthèse du point, j'ouvre l'écran du projet "Alpha"
    Et sur la synthèse du point, je demande la synthèse à l'écran
    Alors sur la synthèse du point, le texte de l'écran est celui de l'API

  @ecran
  Scénario: CA-2 La proposition validée est enregistrée comme synthèse avec mon nom
    Quand sur la synthèse du point, j'ouvre l'écran du projet "Alpha"
    Et sur la synthèse du point, je demande la synthèse à l'écran
    Et sur la synthèse du point, j'utilise la proposition en la corrigeant en "Texte relu par la cheffe de projet"
    Et sur la synthèse du point, je publie le point à l'écran
    Alors sur la synthèse du point, la synthèse enregistrée du projet "Alpha" est "Texte relu par la cheffe de projet" saisie par "camille-cp"

  @api
  Scénario: CA-3 Le texte envoyé contient le code de la personne, jamais son nom, et aucun chiffre
    Soit sur la synthèse du point, le collaborateur "Collaborateur 1" a travaillé sur le projet "Alpha"
    Quand sur la synthèse du point, je demande la synthèse par l'API avec les notes "Collaborateur 1 manque 12 jours"
    Alors la réponse a le statut 200
    Et sur la synthèse du point, le texte envoyé au fournisseur contient "COL1"
    Et sur la synthèse du point, le texte envoyé au fournisseur ne contient pas "Collaborateur"
    Et sur la synthèse du point, le texte envoyé au fournisseur ne contient aucun chiffre hors code

  @ecran @api
  Scénario: CA-4 Fonction coupée : pas de bouton et une réponse 503
    Soit sur la synthèse du point, la fonction est coupée
    Quand sur la synthèse du point, j'ouvre l'écran du projet "Alpha"
    Alors sur la synthèse du point, l'écran n'a pas de bouton de proposition et dit que la fonction est désactivée
    Quand sur la synthèse du point, je demande la synthèse par l'API pour le projet "Alpha"
    Alors la réponse a le statut 503
    Et sur la synthèse du point, aucun appel d'IA n'est journalisé

  @ecran @api
  Scénario: CA-5 Plafond de 20 synthèses atteint : bouton désactivé et réponse 429 sans appel
    Soit sur la synthèse du point, 20 synthèses ont déjà été demandées aujourd'hui
    Quand sur la synthèse du point, j'ouvre l'écran du projet "Alpha"
    Alors sur la synthèse du point, l'écran annonce le plafond et désactive le bouton
    Quand sur la synthèse du point, je demande la synthèse par l'API pour le projet "Alpha"
    Alors la réponse a le statut 429
    Et sur la synthèse du point, rien n'a été envoyé au fournisseur
    Et sur la synthèse du point, 20 appels d'IA sont journalisés
