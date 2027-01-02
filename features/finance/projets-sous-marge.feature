# language: fr
# Story: US-059
Fonctionnalité: Liste des projets sous leur marge vendue sur Finance
  Afin de voir tous les projets qui perdent de la marge, pas seulement les critiques de l'accueil
  En tant que directeur de projets
  Je veux la liste des projets sous leur marge vendue, triée par montant perdu, avec son périmètre nommé

  # Même règle de marge perdue que l'accueil (MargePerduProjet, ADR-012) ; la cohérence accueil / Finance par projet est dans tests/Integration/Parite/CoherenceAccueilDashboardsTest.php.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  Scénario: CA-1 La liste nomme son périmètre et renvoie chaque ligne vers la fiche projet
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, la liste des projets sous leur marge vendue compte 1 projet renvoyant vers sa fiche
    Et sur la finance, la tuile de la liste sous marge "marge_perdue" dit "Tous les projets sous leur marge vendue"
    Et sur la finance, la tuile de la liste sous marge "marge_perdue" dit "1,0 k€"
    Et sur la finance, la tuile de la liste sous marge "projets_sous_marge" dit "1 sur 1"

  Scénario: CA-2 Coûts masqués : la liste, les montants et le tri ne sont pas affichés
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'ouvre l'écran
    Alors sur la finance, la liste des projets sous leur marge vendue dit "La liste est masquée"
    Et sur la finance, aucun montant de la liste sous marge n'est affiché
    Et sur la finance, la tuile de la liste sous marge "marge_perdue" dit "Masquée"

  @api
  Scénario: Parité : l'API liste le même projet que l'écran
    Soit je suis connecté avec le profil "Dominique"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'appelle l'API
    Alors sur la finance, l'API donne 1 projet sous leur marge vendue

  @api
  Scénario: Parité masquée : l'API ne donne aucune liste quand les coûts sont masqués
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur la finance, un projet de 100000 € a produit 20 jours le mois dernier et facturé 12000 €
    Quand sur la finance, j'appelle l'API
    Alors sur la finance, l'API ne donne aucune liste de projets sous leur marge vendue
