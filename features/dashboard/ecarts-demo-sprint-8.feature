# language: fr
# Story: US-066
Fonctionnalité: Écarts de la démonstration du sprint 8 : filtre ignoré, nuage, marge finale, choix du temps et action échue
  Afin de lire sans interpréter des codes techniques ni des chiffres manquants
  En tant que directeur de La Fabrique et chef de projet
  Je veux des messages, un nuage, un tableau, un écran Temps et une action échue qui disent ce qu'ils montrent

  # Fidélité aux maquettes dashboard-projets, filtres-dashboards, fiche-projet-temps, accueil-chef-de-projet : écarts admis dans la fiche US-066.
  # axe-core : Tools/axe-audit.mjs (README, section « Accessibilité »), dashboard Projets et Temps dans les deux thèmes.
  # La mise en page à 1 470 px et 375 px se mesure dans le navigateur (Tools/verifier-mobile.sh) ; ici, le balisage qui la garantit.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Le message « Filtre ignoré » cite les libellés de la santé, jamais ses codes
    Soit je suis connecté avec le profil "Dominique"
    Quand sur le dashboard projets, j'ouvre l'écran avec "?sante=inconnue"
    Alors sur le dashboard Projets, le message « Filtre ignoré » cite "Critique, À surveiller, Sous contrôle"
    Et sur le dashboard Projets, le message « Filtre ignoré » ne cite ni "a_surveiller" ni "sous_controle"

  @ecran @api
  Scénario: CA-2 Le nuage dit « 8 projets sur 12 » et nomme les quatre absents avec la raison
    Soit je suis connecté avec le profil "Dominique"
    Et sur le dashboard Projets, 8 projets ont une dérive et une marge calculables
    Et sur le dashboard Projets, 4 projets n'ont aucun reste à faire saisi
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard Projets, la légende du nuage dit "8 projets sur 12"
    Et sur le dashboard Projets, la liste sous le nuage nomme 4 projets absents avec la raison "dérive inconnue et marge non calculée"
    Et sur le dashboard Projets, l'API donne 4 projets hors nuage

  @ecran
  Scénario: CA-2 bis Coûts masqués, le nuage n'indique aucun projet absent qui laisserait deviner une marge
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur le dashboard Projets, 2 projets n'ont aucun reste à faire saisi
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard Projets, aucune liste de projets absents du nuage n'est affichée

  @ecran
  Scénario: CA-3 La cellule « Marge finale » garde la marge et « vendue » ensemble
    Soit je suis connecté avec le profil "Dominique"
    Et sur le dashboard Projets, 2 projets ont une dérive et une marge calculables
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard Projets, chaque cellule « Marge finale » est un bloc qui ne se coupe pas

  @ecran
  Scénario: CA-4 « Par lot » est dans le même groupe de choix que « Par personne » et « Par profil »
    Soit je suis connecté avec le profil "Camille"
    Et sur le dashboard Projets, un projet "Application mobile" de "camille-cp"
    Quand sur le dashboard Projets, j'ouvre l'écran Temps de "Application mobile"
    Alors sur le dashboard Projets, les choix "Par personne, Par profil, Par lot" sont dans un même groupe

  @ecran @api
  Scénario: CA-5 Une action échue ouvre la note d'origine et le dit
    Soit je suis connecté avec le profil "Camille"
    Et sur le dashboard Projets, un projet "Application mobile" de "camille-cp"
    Et sur le dashboard Projets, une note d'action "Valider le périmètre de recette" écrite le "12/12/2026" est échue depuis "2" jours
    Quand sur le dashboard Projets, j'ouvre l'accueil du chef de projet
    Alors sur le dashboard Projets, l'action échue dit "Action issue d'une note du 12/12"
    Et sur le dashboard Projets, l'action échue ouvre le fil de notes à cette note
    Et sur le dashboard Projets, le fil de notes contient la note "Valider le périmètre de recette"
    Et sur le dashboard Projets, l'API de l'accueil donne la note d'origine de l'action échue
