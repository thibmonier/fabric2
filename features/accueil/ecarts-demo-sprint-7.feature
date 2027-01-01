# language: fr
# Story: US-051
Fonctionnalité: Écarts de la démonstration du sprint 7 : chiffres, staffing, liste, finance et menu
  Afin de faire confiance à ce que je lis le 1er du mois, dans « À traiter » et dans la liste des projets
  En tant que directeur de La Fabrique
  Je veux des chiffres sans incohérence ni texte trompeur

  # Fidélité aux maquettes chiffres-bu, dashboard-staffing, liste-projets, dashboard-finance : écarts admis dans la fiche US-051.
  # axe-core : Tools/axe-audit.mjs (README, section « Accessibilité »), écrans /staffing et /finance dans les deux thèmes.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran @api
  Scénario: CA-1 Le 1er du mois sans temps saisi, les chiffres de la BU sont ceux du mois précédent et le disent
    Soit nous sommes le "01/01/2027"
    Et je suis connecté avec le profil "Dominique"
    Et sur l'accueil du directeur, 20 jours de temps sont saisis le "14/12/2026"
    Quand sur l'accueil du directeur, j'ouvre la page d'accueil de la BU
    Alors sur l'accueil du directeur, les tuiles de la BU portent la mention "Chiffres de décembre : aucun temps saisi en janvier"
    Et sur l'accueil du directeur, la tuile "tace" de la BU n'est pas « Non disponible »
    Et sur l'accueil du directeur, l'API des chiffres de la BU donne le mois "2026-12" avec le repli "2027-01"

  @ecran
  Scénario: CA-2 « À traiter » ne dit pas qu'aucun profil n'est libre quand le tableau des profils annonce des jours libres
    Soit je suis connecté avec le profil "Dominique"
    Et sur les ressources, "Sam" de profil "dev_back" est affecté 2.5 jours par semaine
    Et sur les ressources, un besoin de 3 jours par semaine de "dev_back" sur la semaine 1 et la semaine 2
    Quand sur les ressources, j'ouvre l'écran
    Alors sur le staffing du directeur, « À traiter » ne dit pas qu'aucun profil "dev_back" n'est libre
    Et sur le staffing du directeur, « À traiter » et le tableau des profils nomment la même fenêtre de semaines

  @ecran
  Scénario: CA-3 La liste des projets lit les jours en entiers
    Soit je suis connecté avec le profil "Camille"
    Et sur la liste des projets, un projet de 100 jours dont 20 sont consommés et 17,99 restent à faire
    Quand sur la liste des projets, j'ouvre la liste
    Alors sur la liste des projets, le reste se lit "18 j" et l'atterrissage "38 j"

  @ecran
  Scénario: CA-4 Le poids des clients est à l'échelle de 100 %
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, quatre clients sous contrat pèsent 42, 30, 18 et 10 % de l'activité
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, la barre du premier client occupe 42 % d'une échelle de 100
    Et sur la finance, la somme des barres ne dépasse pas 100

  @ecran
  Scénario: CA-5 Le texte des coûts reste sous la marge, jamais sous le CA produit
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, « les coûts sont réservés au directeur » n'apparaît que sous la marge

  @ecran
  Scénario: CA-6 Sans projet consulté, l'entrée « Staffing » du menu ouvre le staffing du premier projet
    Soit je suis connecté avec le profil "Camille"
    Et sur le menu, Camille a 2 projets et n'en a consulté aucun
    Quand sur le menu, j'ouvre l'accueil
    Alors sur le menu, l'entrée « Staffing » mène au staffing du premier projet
    Et sur le menu, l'entrée « Fiche projet » mène à la fiche du premier projet
