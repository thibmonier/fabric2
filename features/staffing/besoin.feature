# language: fr
# Story: US-047
Fonctionnalité: Déclarer un besoin de staffing sur un projet
  Afin que le directeur voie ce qu'il manque pour livrer
  En tant que chef de projet
  Je veux déclarer un besoin (profil, jours par semaine, période, certitude) et voir s'il est couvert

  # Fidélité à la maquette staffing-besoin (clair, sombre, mobile) : écarts admis dans la fiche US-047.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et sur le besoin, un projet "Alpha" de "camille-cp"
    Et sur le besoin, des profils connus "dev_back" et "qa"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 Un besoin complet est déclaré, daté et attribué, puis lu par le directeur
    Quand sur le besoin, je déclare à l'écran "dev_back" à "3,5" jours du "01/02/2027" au "26/02/2027" en "ferme"
    Alors sur le besoin, un besoin "dev_back" de "3.5" jours est enregistré par "camille-cp"
    Et sur le besoin, l'écran liste "Dév. back" avec "Non couvert : 14 j"
    Quand je suis connecté avec le profil "Dominique"
    Et sur le besoin, le directeur ouvre le staffing et ressources
    Alors sur le besoin, la tuile "besoins" du directeur ne dit pas "Aucun besoin déclaré"

  @ecran @api
  Scénario: CA-2 Une saisie incomplète est refusée avec un message par champ (écran et API 422)
    Quand sur le besoin, je déclare à l'écran "" à "" jours du "" au "" en ""
    Alors sur le besoin, les champs "profil", "jours", "du", "au" et "certitude" affichent un message
    Et sur le besoin, aucun besoin n'est enregistré
    Quand sur le besoin, j'appelle l'API pour déclarer une saisie vide
    Alors sur le besoin, l'API répond 422 en nommant les 5 champs

  @ecran
  Scénario: CA-2 bis La date de fin avant le début et des jours hors du pas de 0,5 sont refusés
    Quand sur le besoin, je déclare à l'écran "qa" à "2,3" jours du "26/02/2027" au "01/02/2027" en "probable"
    Alors sur le besoin, les champs "jours" et "au" affichent un message
    Et sur le besoin, aucun besoin n'est enregistré

  @ecran @api
  Scénario: CA-3 Le besoin dit s'il est non couvert, couvert ou couvert en provisoire, comme l'API
    Soit sur le besoin, un besoin "dev_back" de 5 jours du "01/02/2027" au "12/02/2027" en "ferme"
    Et sur le besoin, un besoin "qa" de 2 jours du "08/02/2027" au "12/02/2027" en "probable"
    Et sur le besoin, "Léa" de profil "dev_back" est affectée 5 jours en "ferme" sur les semaines du "01/02/2027" et du "08/02/2027"
    Et sur le besoin, "Nina" de profil "qa" est affectée 2 jours en "provisoire" sur la semaine du "08/02/2027"
    Quand sur le besoin, j'ouvre le staffing du projet
    Alors sur le besoin, "dev_back" est "couvert"
    Et sur le besoin, "qa" est "couvert_en_provisoire"
    Et sur le besoin, l'API donne les mêmes états que l'écran

  @ecran
  Scénario: CA-3 bis Sans affectation, tout le besoin est non couvert
    Soit sur le besoin, un besoin "dev_back" de 5 jours du "01/02/2027" au "12/02/2027" en "ferme"
    Quand sur le besoin, j'ouvre le staffing du projet
    Alors sur le besoin, "dev_back" est "non_couvert" avec "Non couvert : 10 j"

  @ecran
  Scénario: CA-4 Supprimer demande confirmation : garder conserve le besoin, supprimer le retire
    Soit sur le besoin, un besoin "qa" de 2 jours du "08/02/2027" au "12/02/2027" en "probable"
    Quand sur le besoin, j'ouvre le staffing du projet
    Et sur le besoin, je demande la suppression du besoin "qa"
    Alors sur le besoin, la confirmation "Supprimer ce besoin ? Il quitte le staffing du projet." est affichée
    Quand sur le besoin, je garde le besoin
    Alors sur le besoin, un besoin "qa" est enregistré
    Quand sur le besoin, je demande la suppression du besoin "qa"
    Et sur le besoin, je confirme la suppression
    Alors sur le besoin, aucun besoin n'est enregistré

  @ecran @api
  Scénario: CA-5 Le directeur ne déclare pas de besoin (le chef d'un autre projet non plus : test d'API BesoinsApiTest)
    Quand je suis connecté avec le profil "Dominique"
    Et sur le besoin, j'ouvre le staffing du projet
    Alors sur le besoin, le formulaire de déclaration n'est pas proposé
    Et sur le besoin, l'API refuse la déclaration avec 403
    Et sur le besoin, aucun besoin n'est enregistré

  @ecran @api
  Scénario: US-053 CA-2 Au-delà de 20 besoins, la déclaration est refusée par l'écran comme par l'API (422)
    Soit sur le besoin, le projet porte déjà 20 besoins
    Quand sur le besoin, je déclare à l'écran "qa" à "2" jours du "01/02/2027" au "26/02/2027" en "probable"
    Alors sur le besoin, l'écran refuse la déclaration en rappelant le plafond de 20 besoins
    Et sur le besoin, l'API refuse la déclaration avec 422
    Et sur le besoin, le projet compte toujours 20 besoins
