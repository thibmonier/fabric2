# language: fr
# Story: US-019
Fonctionnalité: Activité des 4 semaines suivantes et alertes de staffing
  Afin d'anticiper l'intercontrat
  En tant que directeur de projets
  Je veux voir par semaine qui est en ferme, en provisoire, en congés ou sans mission

  # Fidélité à la maquette : section « Staffing et ressources » de accueil-directeur-alimente (clair et sombre), écarts admis dans la fiche US-019.
  # axe-core : Tools/axe-audit.mjs (README, section « Accessibilité »), accueil du directeur dans les deux thèmes.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Dominique"

  @ecran
  Scénario: CA-1 L'accueil donne par semaine les effectifs et le taux d'intercontrat
    Soit sur l'activité, 10 personnes facturables
    Et sur l'activité, 6 personnes sont en ferme en semaine 1
    Et sur l'activité, 1 personnes sont en provisoire en semaine 1
    Et sur l'activité, 1 personnes sont en congés en semaine 1
    Quand sur l'activité, j'ouvre l'accueil du directeur
    Alors sur l'activité, la semaine 1 affiche 6 ferme, 1 provisoire, 1 en congés et 2 sans mission
    Et sur l'activité, la semaine 1 affiche un taux de "22,22 %", "Critique"
    Et sur l'activité, le KPI intercontrat affiche "Critique"

  @ecran
  Scénario: CA-2 Un taux de 12 % signale la semaine en orange avec un libellé
    Soit sur l'activité, 25 personnes facturables
    Et sur l'activité, 22 personnes sont en ferme en semaine 1
    Quand sur l'activité, j'ouvre l'accueil du directeur
    Alors sur l'activité, la semaine 1 affiche un taux de "12,00 %", "À surveiller"
    Et sur l'activité, la semaine 1 est signalée "À surveiller" avec un libellé

  @ecran
  Scénario: CA-3 Le graphique a son tableau de données lisible au clavier et au lecteur d'écran
    Soit sur l'activité, 4 personnes facturables
    Et sur l'activité, 4 personnes sont en ferme en semaine 1
    Quand sur l'activité, j'ouvre l'accueil du directeur
    Alors sur l'activité, le tableau de données a 4 lignes lisibles par un lecteur d'écran

  @ecran @api
  Scénario: CA-4 Aucun motif d'absence n'est affiché ni présent dans l'API
    Soit sur l'activité, 4 personnes facturables
    Et sur l'activité, 3 personnes sont en ferme en semaine 1
    Et sur l'activité, 1 personnes sont en congés en semaine 2
    Quand sur l'activité, j'ouvre l'accueil du directeur
    Alors sur l'activité, l'accueil ne contient aucun motif d'absence
    Quand sur l'activité, j'appelle l'API
    Alors sur l'activité, la réponse de l'API ne contient aucun motif d'absence

  @ecran
  Scénario: CA-5 Une personne non facturable sans mission n'entre pas dans le taux
    Soit sur l'activité, 4 personnes facturables
    Et sur l'activité, 4 personnes sont en ferme en semaine 1
    Et sur l'activité, une personne non facturable sans mission
    Quand sur l'activité, j'ouvre l'accueil du directeur
    Alors sur l'activité, la semaine 1 affiche un taux de "0,00 %", "Normal"

  @ecran @api
  Scénario: Parité : l'écran et l'API donnent les mêmes valeurs
    Soit sur l'activité, 12 personnes facturables
    Et sur l'activité, 7 personnes sont en ferme en semaine 1
    Et sur l'activité, 2 personnes sont en provisoire en semaine 2
    Et sur l'activité, 3 personnes sont en congés en semaine 2
    Quand sur l'activité, j'ouvre l'accueil du directeur
    Et sur l'activité, j'appelle l'API
    Alors sur l'activité, l'API répond 200
    Et sur l'activité, l'écran et l'API donnent les mêmes effectifs, taux et niveaux

  @api
  Scénario: Le chef de projet n'a pas accès à l'activité de l'entité
    Soit je suis connecté avec le profil "Camille"
    Quand sur l'activité, j'appelle l'API
    Alors sur l'activité, l'API répond 403
