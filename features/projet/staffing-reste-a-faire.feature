# language: fr
# Story: US-061
Fonctionnalité: Confronter le staffing prévu et le reste à faire
  Afin de connaître l'écart en jours et la date de fin qui en résulte
  En tant que chef de projet
  Je veux voir, sur le staffing de mon projet, le reste à faire, les jours affectés, l'écart et la fin résultante

  # Fidélité à la maquette staffing-projet-confrontation-etats : écarts admis dans la fiche US-063 (la carte à quatre tuiles de l'US-061 est remplacée).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et nous sommes le "04/01/2027"
    Et sur la confrontation, un projet "Alpha" de "camille-cp"
    Et je suis connecté avec le profil "Camille"

  @ecran @api
  Scénario: CA-1 L'écart en jours est donné avec les jours non couverts
    Soit sur la confrontation, un reste à faire de "146" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 24 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la carte dit "Écart" avec "−26 j"
    Et sur la confrontation, la carte dit "Écart" avec "Non couvert"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: CA-2 La date de fin résultante est la semaine où le cumul atteint le reste à faire
    Soit sur la confrontation, un reste à faire de "20" j
    Et sur la confrontation, la fin prévue du projet est le "11/01/2027"
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 8 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la ligne "Projet" dit "S4 · 25/01" et "cumul atteint"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: CA-3 Un staffing insuffisant n'invente aucune date
    Soit sur la confrontation, un reste à faire de "146" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 24 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la ligne "Projet" dit "Non couvert" et "aucune extrapolation"
    Et sur la confrontation, la ligne "Projet" n'indique aucune date de fin
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: CA-4 Sans reste à faire saisi, l'écran le dit et renvoie vers la saisie
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la carte dit "Reste à faire non saisi"
    Et sur la confrontation, la carte renvoie vers la saisie du reste à faire
    Et sur la confrontation, la carte n'affiche aucun écart ni aucune date de fin
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: CA-5 Le provisoire est distingué du ferme
    Soit sur la confrontation, un reste à faire de "146" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 16 semaines à partir du "04/01/2027"
    Et sur la confrontation, "Inès" de profil "dev_front" est affecté "5" jours en "provisoire" chaque semaine pendant 8 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la carte dit "Staffing prévu" avec "80 j fermes · 40 j provisoires"
    Et sur la confrontation, la ligne "Projet" porte "80 j" de ferme, "40 j" de provisoire et un écart de "−26 j"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran
  Scénario: Le reste à faire saisi change l'écart affiché
    Soit sur la confrontation, un reste à faire de "146" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 24 semaines à partir du "04/01/2027"
    Quand sur la confrontation, le reste à faire saisi passe à "100" j
    Et sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la carte dit "Écart" avec "+20 j"
    Et sur la confrontation, la carte dit "Écart" avec "Couvert"
    Et sur la confrontation, la ligne "Projet" dit "S20 · 17/05" et "cumul atteint"

  @ecran
  Scénario: La fiche rappelle la confrontation en une ligne
    Soit sur la confrontation, un reste à faire de "20" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 8 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre la fiche du projet
    Alors sur la confrontation, la fiche rappelle "Fin prévue : semaine du 25/01"
    Et sur la confrontation, la fiche renvoie vers le staffing du projet

  @ecran @api
  Scénario: Un chef de projet qui n'est pas responsable du projet n'y accède pas
    Soit sur la confrontation, un projet "Beta" de "autre-cp"
    Quand sur la confrontation, j'ouvre le staffing du projet "Beta"
    Alors sur la confrontation, l'accès est refusé avec 404
    Quand sur la confrontation, j'appelle l'API du staffing du projet "Beta"
    Alors sur la confrontation, l'accès est refusé avec 404

  @ecran
  Scénario: Le directeur lit la confrontation
    Soit sur la confrontation, un reste à faire de "20" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 8 semaines à partir du "04/01/2027"
    Quand je suis connecté avec le profil "Dominique"
    Et sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la ligne "Projet" dit "S4 · 25/01" et "cumul atteint"

  # US-063 : la confrontation profil par profil (CA-2 à CA-5), mêmes chiffres que l'API (CA-6).

  @ecran @api
  Scénario: US-063 CA-2 Un profil non couvert dit combien de jours lui manquent
    Soit sur la confrontation, un reste à faire de "62" j pour le profil "dev_back"
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 8 semaines à partir du "04/01/2027"
    Et sur la confrontation, "Hugo" est affecté "10" jours en "provisoire" la semaine du "01/03/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la ligne "Dév. back" dit "−12 j" et "Non couvert"
    Et sur la confrontation, la ligne "Dév. back" dit "manque 12 j sur l'horizon" et "50 j"
    Et sur la confrontation, le tableau porte une ligne par profil puis une ligne "Projet"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: US-063 CA-3 La date de fin d'un profil couvert est la semaine où son cumul atteint son reste à faire
    Soit sur la confrontation, un reste à faire de "40" j pour le profil "qa"
    Et sur la confrontation, "Ines" de profil "qa" est affectée "5" jours en "ferme" chaque semaine pendant 8 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la ligne "QA" dit "S8 · 22/02" et "cumul atteint"
    Et sur la confrontation, la ligne "QA" n'est pas marquée « non couvert »
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: US-063 CA-4 Le reste à faire sans profil reste sur une ligne Non ventilé
    Soit sur la confrontation, un reste à faire de "28" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 4 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la ligne "Non ventilé" dit "28 j" et "jamais réparti sur un profil"
    Et sur la confrontation, la ligne "Non ventilé" renvoie vers la saisie par profil
    Et sur la confrontation, la ligne "Dév. back" dit "Reste à faire non saisi"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: US-063 CA-5 Un profil sans reste à faire ne compte pas zéro et n'entre pas dans le total
    Soit sur la confrontation, un reste à faire de "16" j pour le profil "ux"
    Et sur la confrontation, "Lea" de profil "ux" est affectée "4" jours en "ferme" chaque semaine pendant 4 semaines à partir du "04/01/2027"
    Et sur la confrontation, "Hugo" de profil "qa" est affecté "5" jours en "ferme" chaque semaine pendant 4 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la ligne "QA" dit "Reste à faire non saisi" et "saisir le reste à faire"
    Et sur la confrontation, la ligne "QA" renvoie vers la saisie par profil
    Et sur la confrontation, la ligne "Projet" porte "16 j" de ferme, "0 j" de provisoire et un écart de "0 j"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran
