# language: fr
# Story: US-053
Fonctionnalité: Constats mineurs des audits du sprint 7
  Afin de livrer des écrans sans défaut mineur restant
  En tant que développeur de La Fabrique
  Je veux que les seuils suivent l'horloge injectée et que les libellés et états vides disent la vérité

  # CA-2 (plafond de besoins) : features/staffing/besoin.feature. CA-3 (import Float) : features/integration/float.feature.
  # CA-5 (en-tête à 375 px) n'est pas couvert ici : TASK-392 et TASK-393 attendent la validation de la maquette par le PO.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  Scénario: CA-1 Un seuil valable demain selon l'horloge n'est appliqué par aucune lecture
    Soit nous sommes le "01/01/2020"
    Et sur les constats mineurs, des seuils valables seulement à partir du "01/06/2026" sont posés
    Quand sur les constats mineurs, les lectures de seuils sont exécutées
    Alors sur les constats mineurs, aucune lecture n'applique ces seuils

  @ecran @api
  Scénario: CA-4 Les trois tuiles d'intercontrat nomment leur fenêtre
    Soit je suis connecté avec le profil "Dominique"
    Et sur l'activité, 10 personnes facturables
    Et sur l'activité, 6 personnes sont en ferme en semaine 1
    Quand sur l'activité, j'ouvre l'accueil du directeur
    Alors sur l'activité, le KPI intercontrat affiche "semaine la plus exposée"
    Quand sur les ressources, j'ouvre l'écran
    Alors sur les ressources, la tuile "intercontrat" affiche "moyenne 4 semaines"
    Quand sur les chiffres de la BU, je consulte le mois dernier
    Alors sur les constats mineurs, le chiffre "intercontrat" de la BU s'intitule "Intercontrat, semaine en cours"

  @ecran
  Scénario: CA-6 Finance sans donnée : le directeur voit « Aucune donnée à afficher »
    Soit je suis connecté avec le profil "Dominique"
    Quand sur la finance, j'ouvre l'écran
    Alors sur les constats mineurs, l'écran Finance affiche « Aucune donnée à afficher »

  @ecran
  Scénario: CA-6 Finance sans donnée : l'administrateur le voit aussi
    Soit je suis connecté avec le profil "Administrateur démo"
    Quand sur la finance, j'ouvre l'écran
    Alors sur les constats mineurs, l'écran Finance affiche « Aucune donnée à afficher »

  # CA-5 (TASK-393, TASK-395) : en-tête replié. Le balisage porte le repli ; la mesure à 375 px est faite par Tools/verifier-mobile.sh --maquette.
  @ecran
  Scénario: CA-5 L'en-tête propose recherche et menu, repliés, sur l'accueil et les trois dashboards
    Soit je suis connecté avec le profil "Dominique"
    Quand sur l'en-tête mobile, j'ouvre "/accueil"
    Alors sur l'en-tête mobile, la barre propose la recherche et le menu repliés
    Et sur l'en-tête mobile, le thème, le profil et la fraîcheur sont dans le menu
    Quand sur l'en-tête mobile, j'ouvre "/dashboard/projets"
    Alors sur l'en-tête mobile, la barre propose la recherche et le menu repliés
    Quand sur l'en-tête mobile, j'ouvre "/staffing"
    Alors sur l'en-tête mobile, la barre propose la recherche et le menu repliés
    Quand sur l'en-tête mobile, j'ouvre "/finance"
    Alors sur l'en-tête mobile, la barre propose la recherche et le menu repliés

  @ecran
  Scénario: CA-5 bis Le champ de recherche est sous l'icône et le titre de la page suit la barre
    Soit je suis connecté avec le profil "Dominique"
    Quand sur l'en-tête mobile, j'ouvre "/dashboard/projets"
    Alors sur l'en-tête mobile, le champ de recherche est dans la zone liée au bouton de recherche
    Et sur l'en-tête mobile, le titre de la page est le premier titre après la barre

  @ecran
  Scénario: CA-5 ter Sans recherche (administrateur), seule l'icône du menu est proposée
    Soit je suis connecté avec le profil "Administrateur démo"
    Quand sur l'en-tête mobile, j'ouvre "/imports"
    Alors sur l'en-tête mobile, la barre ne propose que le menu
