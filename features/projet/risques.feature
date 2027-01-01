# language: fr
# Story: US-060
Fonctionnalité: Suivre au plus trois risques majeurs d'un projet
  Afin de traiter les risques et de voir en tête du point hebdomadaire toute action échue
  En tant que chef de projet
  Je veux déclarer, modifier et clore au plus trois risques ouverts, chacun avec une action, un responsable et une échéance

  # Fidélité aux maquettes fiche-projet-risques, risque-formulaire et point-hebdomadaire-actions-echues : écarts admis dans la fiche US-060.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et nous sommes le "05/01/2027"
    Et sur les risques, un projet "Alpha" de "camille-cp"
    Et je suis connecté avec le profil "Camille"

  @ecran @api
  Scénario: CA-1 Un risque déclaré apparaît dans la carte avec son action et son échéance
    Quand sur les risques, je déclare à l'écran le risque "Recette décalée" de gravité "elevee", action "Bloquer trois créneaux", responsable "Hugo Lemaire", échéance "29/01/2027"
    Alors sur les risques, la carte liste "Recette décalée" avec "Gravité élevée", "Bloquer trois créneaux" et "29/01"
    Et sur les risques, l'API donne la même liste que l'écran

  @ecran @api
  Scénario: CA-2 Un quatrième risque est refusé par l'écran comme par l'API
    Soit sur les risques, le projet porte déjà 3 risques ouverts
    Alors sur les risques, le bouton d'ajout est désactivé avec l'explication de la limite
    Quand sur les risques, je déclare à l'écran le risque "Quatrième" de gravité "faible", action "Agir", responsable "Camille", échéance "29/01/2027"
    Alors sur les risques, l'écran refuse avec "Trois risques majeurs au plus : clos ou modifie l'un d'eux"
    Et sur les risques, le projet porte toujours 3 risques ouverts
    Quand sur les risques, j'appelle l'API pour déclarer un quatrième risque
    Alors sur les risques, l'API répond 422 avec "Trois risques majeurs au plus : clos ou modifie l'un d'eux"

  @ecran @api
  Scénario: CA-3 Chaque champ manquant reçoit son message
    Quand sur les risques, je déclare à l'écran le risque "" de gravité "", action "", responsable "", échéance ""
    Alors sur les risques, les champs "libelle", "gravite", "action", "responsable" et "echeance" affichent un message
    Et sur les risques, le projet porte toujours 0 risques ouverts
    Quand sur les risques, j'appelle l'API pour déclarer une saisie vide
    Alors sur les risques, l'API répond 422 en nommant les 5 champs

  @ecran
  Scénario: CA-4 Une action échue est citée en tête du point hebdomadaire, avant les autres sections
    Soit sur les risques, un risque ouvert "Départ du développeur back" dont l'action est à faire pour le "02/01/2027"
    Quand sur les risques, j'ouvre le point hebdomadaire du projet
    Alors sur les risques, le bandeau "Actions de risque échues" cite "Départ du développeur back", son action et l'échéance "02/01" échue depuis 3 jours
    Et sur les risques, le bandeau précède la première section du point
    Et sur les risques, l'API du point à ouvrir expose 1 risque échu

  @ecran
  Scénario: CA-4 bis Sans action échue, le point n'a pas de bandeau
    Soit sur les risques, un risque ouvert "Départ du développeur back" dont l'action est à faire pour le "29/01/2027"
    Quand sur les risques, j'ouvre le point hebdomadaire du projet
    Alors sur les risques, le point n'a pas de bandeau d'actions échues

  @ecran
  Scénario: CA-5 Un risque clos sort de la carte, du compte et du point, après confirmation
    Soit sur les risques, un risque ouvert "Départ du développeur back" dont l'action est à faire pour le "02/01/2027"
    Quand sur les risques, je demande la clôture du risque "Départ du développeur back"
    Alors sur les risques, la confirmation de clôture est affichée
    Quand sur les risques, je garde le risque
    Alors sur les risques, la carte liste "Départ du développeur back" avec "Échue depuis 3 jours"
    Quand sur les risques, je demande la clôture du risque "Départ du développeur back"
    Et sur les risques, je confirme la clôture
    Alors sur les risques, la carte ne liste plus "Départ du développeur back"
    Et sur les risques, le projet porte toujours 0 risques ouverts
    Quand sur les risques, j'ouvre le point hebdomadaire du projet
    Alors sur les risques, le point n'a pas de bandeau d'actions échues

  @ecran
  Scénario: CA-5 bis Un risque se modifie depuis la carte
    Soit sur les risques, un risque ouvert "Départ du développeur back" dont l'action est à faire pour le "29/01/2027"
    Quand sur les risques, je modifie à l'écran le risque "Départ du développeur back" en "Départ du développeur front" de gravité "faible", action "Transférer", responsable "Yanis", échéance "12/02/2027"
    Alors sur les risques, la carte liste "Départ du développeur front" avec "Gravité faible", "Transférer" et "12/02"

  @ecran @api
  Scénario: CA-6 Un chef de projet qui n'est pas responsable du projet ne déclare ni ne clôt
    Soit sur les risques, un risque ouvert "Départ du développeur back" dont l'action est à faire pour le "29/01/2027"
    Et sur les risques, un projet "Beta" de "autre-cp"
    Quand sur les risques, j'ouvre la fiche du projet "Beta"
    Alors sur les risques, l'accès est refusé avec 403
    Quand sur les risques, j'appelle l'API pour déclarer un risque sur le projet "Beta"
    Alors sur les risques, l'accès est refusé avec 403
    Quand sur les risques, j'appelle l'API pour clore le risque du projet "Alpha"
    Alors sur les risques, l'accès est refusé avec 403

  @ecran @api
  Scénario: CA-6 bis Le directeur lit les risques sans pouvoir les gérer
    Soit sur les risques, un risque ouvert "Départ du développeur back" dont l'action est à faire pour le "29/01/2027"
    Quand je suis connecté avec le profil "Dominique"
    Et sur les risques, j'ouvre la fiche du projet "Alpha"
    Alors sur les risques, la carte liste "Départ du développeur back" avec "29/01"
    Et sur les risques, aucune action de gestion n'est proposée
    Quand sur les risques, j'appelle la déclaration du composant
    Alors sur les risques, l'accès est refusé avec 403
    Et sur les risques, le projet porte toujours 1 risques ouverts

  @ecran
  Scénario: Un projet sans risque dit qu'aucun risque n'est ouvert
    Quand sur les risques, j'ouvre la fiche du projet "Alpha"
    Alors sur les risques, la carte dit "Aucun risque majeur ouvert"
