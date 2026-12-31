# language: fr
# Story: US-046
Fonctionnalité: Écran « Staffing et ressources » du directeur
  Afin de voir qui est disponible, où il manque du monde et jusqu'où l'activité est couverte
  En tant que directeur
  Je veux un écran avec la charge, la capacité, les personnes à traiter et les besoins par profil

  # Fidélité à la maquette dashboard-staffing (version du sprint 7, clair, sombre et mobile) : écarts admis dans la fiche US-046.
  # axe-core : Tools/axe-audit.mjs (README, section « Accessibilité »), écran /staffing dans les deux thèmes.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 L'écran donne les tuiles, la charge contre la capacité sur douze semaines et les tableaux
    Soit je suis connecté avec le profil "Dominique"
    Et sur les ressources, "Léa" de profil "dev_back" est libre
    Et sur les ressources, "Marc" de profil "devops" est affecté 6.25 jours par semaine
    Et sur les ressources, un besoin de 3.5 jours par semaine de "dev_back" sur la semaine 1 et la semaine 2
    Quand sur les ressources, j'ouvre l'écran
    Alors sur les ressources, les tuiles "intercontrat", "tace", "conges" et "besoins" sont affichées
    Et sur les ressources, le graphique compte 12 semaines
    Et sur les ressources, la tuile "besoins" affiche "7 j"
    Et sur les ressources, le profil "dev_back" a un écart de "+13 j libres"

  @ecran
  Scénario: CA-2 Les personnes libres, sous-chargées ou au-dessus de 100 % sont à traiter
    Soit je suis connecté avec le profil "Dominique"
    Et sur les ressources, "Léa" de profil "dev_back" est libre
    Et sur les ressources, "Marc" de profil "devops" est affecté 6.25 jours par semaine
    Et sur les ressources, "Nina" de profil "qa" est en congés en semaine 1
    Quand sur les ressources, j'ouvre l'écran
    Alors sur les ressources, "Léa" est "Libre" en semaine 1
    Et sur les ressources, "Marc" est "125 %" en semaine 1
    Et sur les ressources, "Marc" est signalé "au-dessus de 100 %" au texte
    Et sur les ressources, "Nina" est "Congés" en semaine 1
    Et sur les ressources, aucun motif d'absence n'est affiché

  @ecran
  Scénario: CA-3 Le directeur filtre par profil et par horizon, l'adresse conserve le filtre
    Soit je suis connecté avec le profil "Dominique"
    Et sur les ressources, "Léa" de profil "dev_back" est libre
    Et sur les ressources, "Nina" de profil "qa" est en congés en semaine 1
    Quand sur les ressources, j'ouvre l'écran avec le profil "qa" et l'horizon "4s"
    Alors sur les ressources, le graphique compte 4 semaines
    Et sur les ressources, la personne "Léa" n'est pas listée
    Et sur les ressources, le profil "qa" est sélectionné dans le filtre

  @ecran
  Scénario: CA-4 Le chef de projet n'a ni l'écran ni l'entrée de menu
    Soit je suis connecté avec le profil "Camille"
    Quand sur les ressources, j'ouvre l'écran
    Alors sur les ressources, l'écran répond 403
    Et sur les ressources, le menu n'a pas d'entrée « Staffing et ressources »
    Et sur les ressources, l'API répond 403

  @ecran
  Scénario: CA-5 Sans affectation importée, chaque bloc dit « Non disponible »
    Soit je suis connecté avec le profil "Dominique"
    Et sur les ressources, "Léa" de profil "dev_back" est sans aucune affectation importée
    Quand sur les ressources, j'ouvre l'écran
    Alors sur les ressources, la tuile "intercontrat" affiche "Non disponible"
    Et sur les ressources, la tuile "besoins" affiche "Non disponible"
    Et sur les ressources, le graphique est « Non disponible »
    Et sur les ressources, la tuile "besoins" n'affiche pas "0 j"

  @ecran
  Scénario: Sans besoin déclaré la tuile le dit au lieu d'afficher zéro
    Soit je suis connecté avec le profil "Dominique"
    Et sur les ressources, "Marc" de profil "devops" est affecté 5 jours par semaine
    Quand sur les ressources, j'ouvre l'écran
    Alors sur les ressources, la tuile "besoins" affiche "Aucun besoin déclaré"

  Scénario: L'écran et l'API donnent les mêmes semaines, capacités et taux
    Soit je suis connecté avec le profil "Dominique"
    Et sur les ressources, "Léa" de profil "dev_back" est libre
    Et sur les ressources, "Marc" de profil "devops" est affecté 6.25 jours par semaine
    Quand sur les ressources, j'ouvre l'écran
    Et sur les ressources, j'appelle l'API
    Alors sur les ressources, l'API répond 200
    Et sur les ressources, l'écran et l'API donnent les mêmes personnes à traiter
