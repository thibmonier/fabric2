# language: fr
# Story: US-059
Fonctionnalité: Les tuiles de l'accueil du directeur renvoient vers leur dashboard
  Afin de retrouver le détail d'un chiffre de l'accueil
  En tant que directeur de projets
  Je veux qu'une tuile de l'accueil m'amène sur le dashboard qui la porte

  # Les valeurs sont comparées à leur dashboard par tests/Integration/Parite/CoherenceAccueilDashboardsTest.php (ADR-012).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  Scénario: CA-3 La tuile « Marge perdue » renvoie vers Finance et la tuile « Intercontrat » vers Staffing
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la cohérence de l'accueil, j'ouvre l'accueil du directeur
    Alors sur la cohérence de l'accueil, la tuile "marge-perdue" renvoie vers "/finance"
    Et sur la cohérence de l'accueil, la tuile "intercontrat" renvoie vers "/staffing"

  Scénario: CA-3 bis Les liens mènent à un dashboard qui répond
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la cohérence de l'accueil, j'ouvre l'accueil du directeur
    Et sur la cohérence de l'accueil, je suis le lien de la tuile "marge-perdue"
    Alors sur la cohérence de l'accueil, la page répond 200

  Scénario: CA-3 ter La tuile « Marge perdue » nomme son périmètre et vise la liste de tous les projets sous leur marge vendue
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la cohérence de l'accueil, j'ouvre l'accueil du directeur
    Alors sur la cohérence de l'accueil, la tuile "marge-perdue" nomme son périmètre "Projets critiques"
    Et sur la cohérence de l'accueil, la tuile "marge-perdue" renvoie vers la section "titre-projets-sous-marge"

  Scénario: CA-4 Coûts masqués : l'accueil de l'administrateur n'a pas la marge perdue, ni lien vers elle
    Soit je suis connecté avec le profil "Administrateur démo"
    Quand sur la cohérence de l'accueil, j'ouvre l'accueil du directeur
    Alors sur la cohérence de l'accueil, aucune tuile "marge-perdue" n'est affichée
