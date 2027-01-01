# language: fr
# Story: US-048
Fonctionnalité: Écran Finance du directeur
  Afin de voir ce que l'entité produit, facture et gagne
  En tant que directeur de projets
  Je veux un écran « Finance » avec le CA produit, la marge, le carnet, la facturation et le détail par projet

  # Écran et API : mêmes handler et même droit (BU_VOIR_FINANCE).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  Scénario: CA-1 Le directeur ouvre Finance depuis le menu et voit les cinq tuiles
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, la page répond 200
    Et sur la finance, le menu propose "Finance"
    Et sur la finance, les tuiles sont "ca_produit, marge, carnet, a_facturer, retard"
    Et sur la finance, la tuile "marge" dit "39,0 %"
    Et sur la finance, la tuile "a_facturer" dit "avance"

  Scénario: CA-2 Les deux graphiques couvrent les douze derniers mois
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, le graphique "ca" compte 12 mois
    Et sur la finance, le graphique "echeancier" compte 12 mois

  Scénario: Les graphiques sont des colonnes posées sur la carte, avec l'alternative accessible repliée
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, le graphique "ca" est en colonnes sur la carte, alternative repliée
    Et sur la finance, le graphique "echeancier" est en colonnes sur la carte, alternative repliée
    Et sur la finance, le graphique "ca" repère les mois sous la cible

  Scénario: Le lien « Réinitialiser » n'apparaît que lorsqu'un filtre est actif
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, le bouton de réinitialisation est "masqué"
    Quand sur la finance, j'ouvre l'écran avec "?periode=trimestre"
    Alors sur la finance, le bouton de réinitialisation est "visible"

  Scénario: Le statut de marge s'écrit avec sa pastille
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, le statut du premier projet commence par "●"

  Scénario: Les factures à émettre signalent le retard et le poids des clients dit la part cumulée, comme l'API
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Et sur la finance, une échéance de 14400 € non facturée était prévue il y a 8 jours
    Et sur la finance, une échéance de 28350 € non facturée est prévue dans 20 jours
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, le bloc "a-emettre" dit "8 jours de retard"
    Et sur la finance, le bloc "a-emettre" dit "28 350 €"
    Et sur la finance, le bloc "poids" dit "1 client fait 100 % de l’activité"
    Quand sur la finance, j'appelle l'API
    Alors sur la finance, l'API donne 2 échéances à émettre pour 42750 €

  Scénario: CA-3 Le tableau renvoie chaque ligne vers la fiche projet et donne la marge perdue totale
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, le tableau compte 1 projet renvoyant vers sa fiche
    Et sur la finance, le total de la marge perdue dit "1,0 k€"

  Scénario: CA-4 Le filtre « Trimestre » suit l'adresse et limite les mois
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran avec "?periode=trimestre"
    Alors sur la finance, la période choisie est "trimestre"
    Et sur la finance, le graphique "ca" compte au plus 3 mois

  Scénario: CA-5 Coûts masqués : aucune marge, le produit et la facturation restent
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, la tuile "marge" dit "Masquée"
    Et sur la finance, aucune marge n'est affichée
    Et sur la finance, le CA produit est masqué
    Et sur la finance, la tuile "a_facturer" dit "Masqué"

  @api
  Scénario: CA-5 bis Le CA produit est masqué à l'administrateur dans l'API comme à l'écran
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'appelle l'API
    Alors sur la finance, la page répond 200
    Et sur la finance, l'API ne donne aucun CA produit

  Scénario: CA-5 ter Le directeur voit le CA produit
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, le tableau dit "10,0 k€" de produit pour le premier projet

  Scénario: CA-6 Le chef de projet est refusé à l'écran et à l'API
    Soit je suis connecté avec le profil "Camille"
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, la page répond 403
    Quand sur la finance, j'appelle l'API
    Alors sur la finance, la page répond 403

  @api
  Scénario: Parité : l'API dit la même chose que l'écran
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'appelle l'API
    Alors sur la finance, la page répond 200
    Et sur la finance, l'API donne 1 projet dont la marge à terminaison est "39.00"
