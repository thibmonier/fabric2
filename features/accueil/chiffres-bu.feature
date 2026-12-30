# language: fr
# Story: US-020
Fonctionnalité: Chiffres de pilotage de la BU
  Afin de suivre l'entité
  En tant que directeur de projets
  Je veux les chiffres du mois avec leur cible, leur tendance et leur formule

  # Scénarios de l'API et du handler partagé avec l'écran. Le bloc de l'accueil du directeur (TASK-278), le détail d'un chiffre (TASK-279)
  # et la parité écran/API attendent la maquette validée par le PO (TASK-270) : leurs scénarios s'ajouteront ici, avec leurs phrases « sur les chiffres de la BU, … ».

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @api
  Scénario: CA-1 Le directeur obtient les huit chiffres du mois avec leur cible
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, 4 personnes facturables ont un TACE de 90 % le mois dernier
    Quand sur les chiffres de la BU, je consulte le mois dernier
    Alors sur les chiffres de la BU, l'API répond 200
    Et sur les chiffres de la BU, les chiffres sont "tace, intercontrat, conges, ca_produit, marge, tjm_realise, carnet, facturation"
    Et sur les chiffres de la BU, le chiffre "tace" vaut "90.00" avec une cible de "85.00"
    Et sur les chiffres de la BU, le chiffre "tace" est "dans" la cible
    Et sur les chiffres de la BU, le chiffre "ca_produit" a une cible de "240000.00" à "320000.00"

  @api
  Scénario: CA-2 Un TACE de 80 % est signalé sous la cible de 85 % avec un libellé
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, 4 personnes facturables ont un TACE de 80 % le mois dernier
    Quand sur les chiffres de la BU, je consulte le mois dernier
    Alors sur les chiffres de la BU, le chiffre "tace" vaut "80.00" avec une cible de "85.00"
    Et sur les chiffres de la BU, le chiffre "tace" est "sous" la cible
    Et sur les chiffres de la BU, le chiffre "tace" porte le libellé "Sous la cible"

  @api
  Scénario: CA-3 La tendance sur six mois et la formule accompagnent chaque chiffre
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, 4 personnes facturables ont un TACE de 80 % le mois dernier
    Quand sur les chiffres de la BU, je consulte le mois dernier
    Alors sur les chiffres de la BU, la tendance de "tace" compte 6 mois dont le dernier est le mois dernier
    Et sur les chiffres de la BU, la formule de "tace" est donnée en toutes lettres

  @api
  Scénario: CA-4 Le chef de projet est refusé
    Soit je suis connecté avec le profil "Camille"
    Quand sur les chiffres de la BU, je consulte le mois en cours
    Alors sur les chiffres de la BU, l'API répond 403

  @api
  Scénario: CA-5 Un mois sans import de temps donne des chiffres non disponibles avec la fraîcheur de la source
    Soit je suis connecté avec le profil "Dominique"
    Et sur les chiffres de la BU, le dernier import de temps date du "2020-02-03"
    Quand sur les chiffres de la BU, je consulte les chiffres de "2020-01"
    Alors sur les chiffres de la BU, le chiffre "tace" est non disponible
    Et sur les chiffres de la BU, le chiffre "ca_produit" est non disponible
    Et sur les chiffres de la BU, la fraîcheur de "tace" est le "2020-02-03"

  @api
  Scénario: Les coûts sont masqués à l'administrateur
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur les chiffres de la BU, 4 personnes facturables ont un TACE de 90 % le mois dernier
    Quand sur les chiffres de la BU, je consulte le mois dernier
    Alors sur les chiffres de la BU, le chiffre "marge" est masqué avec un motif
    Et sur les chiffres de la BU, le chiffre "ca_produit" est masqué avec un motif
    Et sur les chiffres de la BU, le chiffre "tace" est disponible

  @api
  Scénario: Un mois dans le futur est refusé en problème RFC 9457
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les chiffres de la BU, je consulte les chiffres de "2999-01"
    Alors sur les chiffres de la BU, l'API répond 422
