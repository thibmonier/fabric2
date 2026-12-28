# language: fr
# Story: US-008
Fonctionnalité: Marge vendue et marge à terminaison, avec masquage des coûts individuels
  Afin de mesurer la marge perdue sans révéler le coût d'une personne
  En tant que directeur de La Fabrique (et chef de projet)
  Je veux comparer marge vendue et marge à terminaison, à l'écran et dans l'API

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Le DP ouvre le détail d'une marge : formule du CDC §10 et termes
    Soit je suis connecté avec le profil "Dominique"
    Et un projet "Alpha" de "camille-cp" valorisé à 6 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'indicateur "marge-vendue" affiche "30,00 %"
    Et l'indicateur "marge-a-terminaison" affiche "58,00 %"
    Et le détail "marge-a-terminaison" affiche la formule "(montant_contrat - cout_consomme - cout_reste_a_faire - achats) / montant_contrat"
    Et le détail "marge-a-terminaison" affiche le terme "cout_consomme" à "24 000,00 €"

  @ecran @api
  Scénario: CA-2 Une marge à terminaison 22 points sous la marge vendue est signalée rouge avec un libellé
    Soit je suis connecté avec le profil "Camille"
    Et un projet "Alpha" de "camille-cp" valorisé à 6 personnes, montant 100000, coût prévu 40000, achats 30000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'écart de marge est "rouge" et dit "Rouge : la marge à terminaison est trop sous la marge vendue"
    Quand j'appelle l'API des indicateurs du projet "Alpha"
    Alors l'API signale l'écart de marge "rouge" avec le libellé "Rouge : la marge à terminaison est trop sous la marge vendue"

  @ecran @api
  Scénario: CA-3 Un projet de 6 personnes : le CP voit les deux marges sans aucun coût par personne
    Soit je suis connecté avec le profil "Camille"
    Et un projet "Alpha" de "camille-cp" valorisé à 6 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'indicateur "marge-vendue" affiche "30,00 %"
    Et l'indicateur "marge-a-terminaison" affiche "58,00 %"
    Et la page ne contient aucun coût par personne
    Quand j'appelle l'API des indicateurs du projet "Alpha"
    Alors l'API donne la marge "vendue" à "30.00" et la marge "aTerminaison" à "58.00"

  @ecran @api
  Scénario: CA-4 Un projet dont le consommé porte sur 2 personnes : coût et marge à terminaison masqués avec la raison
    Soit je suis connecté avec le profil "Camille"
    Et un projet "Alpha" de "camille-cp" valorisé à 2 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'indicateur "marge-a-terminaison" affiche "Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d'une personne."
    Et la page ne contient pas "8 000,00"
    Quand j'appelle l'API des indicateurs du projet "Alpha"
    Alors l'API masque la marge "aTerminaison" avec la raison "Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d'une personne."
    Et la réponse de l'API ne contient pas "8000"

  @ecran @api
  Scénario: CA-4 bis Le DP voit les valeurs sur les mêmes 2 personnes
    Soit je suis connecté avec le profil "Dominique"
    Et un projet "Alpha" de "camille-cp" valorisé à 2 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'indicateur "marge-a-terminaison" affiche "74,00 %"
    Quand j'appelle l'API des indicateurs du projet "Alpha"
    Alors l'API donne la marge "vendue" à "30.00" et la marge "aTerminaison" à "74.00"

  @ecran @api
  Scénario: CA-5 Un projet sans montant de contrat : marge non calculable, sans division par zéro
    Soit je suis connecté avec le profil "Camille"
    Et un projet "Alpha" de "camille-cp" valorisé à 6 personnes sans montant de contrat
    Quand j'ouvre la fiche du projet "Alpha"
    Alors la réponse a le statut 200
    Et l'indicateur "marge-vendue" affiche "non calculable"
    Et l'indicateur "marge-a-terminaison" affiche "non calculable"
    Quand j'appelle l'API des indicateurs du projet "Alpha"
    Alors la réponse a le statut 200
    Et l'API donne la marge "vendue" non calculable

  @ecran
  Scénario: Le jeu fictif de démonstration montre un atterrissage, un projet à 2 personnes masqué et un projet sans montant
    Soit je suis connecté avec le profil "Camille"
    Et le jeu fictif de démonstration est chargé
    Quand j'ouvre la fiche du projet de code "PRJ-003"
    Alors l'indicateur "atterrissage" affiche une valeur chiffrée
    Et l'indicateur "marge-a-terminaison" affiche une valeur chiffrée
    Quand j'ouvre la fiche du projet de code "PRJ-002"
    Alors l'indicateur "marge-a-terminaison" affiche "Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d'une personne."
    Quand j'ouvre la fiche du projet de code "PRJ-001"
    Alors l'indicateur "marge-vendue" affiche "non calculable"
