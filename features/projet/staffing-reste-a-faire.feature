# language: fr
# Story: US-061
Fonctionnalité: Confronter le staffing prévu et le reste à faire
  Afin de connaître l'écart en jours et la date de fin qui en résulte
  En tant que chef de projet
  Je veux voir, sur le staffing de mon projet, le reste à faire, les jours affectés, l'écart et la fin résultante

  # Fidélité à la maquette staffing-projet-confrontation : écarts admis dans la fiche US-061.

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
    Alors sur la confrontation, la carte dit "Écart" avec "26 j non couverts"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: CA-2 La date de fin résultante est la semaine où le cumul atteint le reste à faire
    Soit sur la confrontation, un reste à faire de "20" j
    Et sur la confrontation, la fin prévue du projet est le "11/01/2027"
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 8 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la carte dit "Fin résultante" avec "Fin prévue : semaine du 25/01"
    Et sur la confrontation, la carte dit "Fin résultante" avec "2 semaines après la fin contractuelle"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran @api
  Scénario: CA-3 Un staffing insuffisant n'invente aucune date
    Soit sur la confrontation, un reste à faire de "146" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 24 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la carte dit "Fin résultante" avec "Non couvert : il manque 26 j"
    Et sur la confrontation, la carte n'indique aucune date de fin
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
    Et sur la confrontation, la carte dit "Avec le ferme seul" avec "66 j non couverts"
    Et sur la confrontation, la carte dit "Avec le provisoire en plus" avec "26 j non couverts"
    Et sur la confrontation, l'API donne les mêmes chiffres que l'écran

  @ecran
  Scénario: Sans provisoire, l'écart n'écrit pas deux fois la même ligne
    Soit sur la confrontation, un reste à faire de "146" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 16 semaines à partir du "04/01/2027"
    Quand sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la carte dit "Écart" avec "Avec le ferme seul"
    Et sur la confrontation, la carte "Écart" ne dit pas "Avec le provisoire en plus"

  @ecran
  Scénario: Le reste à faire saisi change l'écart affiché
    Soit sur la confrontation, un reste à faire de "146" j
    Et sur la confrontation, "Hugo" de profil "dev_back" est affecté "5" jours en "ferme" chaque semaine pendant 24 semaines à partir du "04/01/2027"
    Quand sur la confrontation, le reste à faire saisi passe à "100" j
    Et sur la confrontation, j'ouvre le staffing du projet
    Alors sur la confrontation, la carte dit "Écart" avec "20 j de marge"
    Et sur la confrontation, la carte dit "Fin résultante" avec "Fin prévue : semaine du 17/05"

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
    Alors sur la confrontation, la carte dit "Fin résultante" avec "Fin prévue : semaine du 25/01"
