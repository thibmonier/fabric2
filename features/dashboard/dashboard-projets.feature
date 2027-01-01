# language: fr
# Story: US-057
Fonctionnalité: Dashboard Projets du directeur
  Afin de voir quels projets dérivent et ce qu'ils coûtent
  En tant que directeur de projets
  Je veux un dashboard Projets avec la santé, la dérive, la marge selon la dérive et la liste des projets actifs

  # Écran et API : mêmes handler et même droit (BU_VOIR_PROJETS). Horloge figée de test, projets créés par les étapes.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  Scénario: CA-1 Le directeur ouvre « Dashboard projets » depuis la section « Dashboards » du menu et voit les trois tuiles
    Soit je suis connecté avec le profil "Dominique"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Et sur le dashboard projets, le projet "Espace client" de 560 jours vendus a consommé 310 jours avec 250 jours restants et une santé "vert"
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard projets, la page répond 200
    Et sur le dashboard projets, la section « Dashboards » du menu propose "Dashboard projets, Staffing et ressources, Finance"
    Et sur le dashboard projets, la liste « Projets » du menu ne propose pas "Dashboard projets"
    Et sur le dashboard projets, les tuiles sont "sante, atterrissage, marge"
    Et sur le dashboard projets, la tuile "sante" dit "1 critique"
    Et sur le dashboard projets, la tuile "sante" dit "1 sous contrôle"
    Et sur le dashboard projets, la tuile "atterrissage" dit "920 j"
    Et sur le dashboard projets, la tuile "atterrissage" dit "880 vendus"
    Et sur le dashboard projets, la tuile "atterrissage" dit "dérive de +4,5 %"

  Scénario: CA-2 Le graphique classe les projets par dérive décroissante avec le seuil de 10 % et un libellé par barre
    Soit je suis connecté avec le profil "Dominique"
    Et sur le dashboard projets, le projet "Espace client" de 560 jours vendus a consommé 310 jours avec 250 jours restants et une santé "vert"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard projets, le graphique "derive" classe "Portail adhérents, Espace client" avec un seuil de 10 %
    Et sur le dashboard projets, la barre 1 du graphique "derive" dit "Portail adhérents : +12,5 %, 360 jours pour 320 vendus"

  Scénario: CA-3 Le nuage place chaque projet par dérive et marge, avec son tableau équivalent lisible sans JavaScript
    Soit je suis connecté avec le profil "Dominique"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Et sur le dashboard projets, le projet "Espace client" de 560 jours vendus a consommé 310 jours avec 250 jours restants et une santé "vert"
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard projets, le nuage compte 2 points
    Et sur le dashboard projets, le tableau de données du nuage compte 2 lignes

  Scénario: CA-4 Le tableau est trié par dérive et chaque ligne renvoie à la fiche projet
    Soit je suis connecté avec le profil "Dominique"
    Et sur le dashboard projets, le projet "Espace client" de 560 jours vendus a consommé 310 jours avec 250 jours restants et une santé "vert"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard projets, le tableau liste dans l'ordre "Portail adhérents, Espace client"
    Et sur le dashboard projets, chaque ligne du tableau renvoie vers la fiche de son projet
    Et sur le dashboard projets, la ligne "Portail adhérents" dit "Critique"
    Et sur le dashboard projets, la ligne "Portail adhérents" dit "+12,5 %"
    Et sur le dashboard projets, la ligne "Portail adhérents" dit "360"

  Scénario: CA-4 bis Un tri demandé dans l'adresse change l'ordre, un tri inconnu retombe sur la dérive
    Soit je suis connecté avec le profil "Dominique"
    Et sur le dashboard projets, le projet "Espace client" de 560 jours vendus a consommé 310 jours avec 250 jours restants et une santé "vert"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Quand sur le dashboard projets, j'ouvre l'écran avec "?tri=nom&ordre=asc"
    Alors sur le dashboard projets, le tableau liste dans l'ordre "Espace client, Portail adhérents"
    Quand sur le dashboard projets, j'ouvre l'écran avec "?tri=inconnu"
    Alors sur le dashboard projets, le tableau liste dans l'ordre "Portail adhérents, Espace client"

  Scénario: CA-5 Coûts masqués : ni tuile de marge, ni nuage, ni colonne « Marge finale », ni chiffre déductible
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard projets, la page répond 200
    Et sur le dashboard projets, la tuile "marge" dit "Masquée"
    Et sur le dashboard projets, aucune marge n'est affichée
    Et sur le dashboard projets, le nuage est absent
    Et sur le dashboard projets, la dérive reste affichée

  Scénario: CA-5 bis Le tri par marge finale ne donne pas l'ordre des marges quand les coûts sont masqués
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur le dashboard projets, le projet "Espace client" de 560 jours vendus a consommé 310 jours avec 250 jours restants et une santé "vert"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Quand sur le dashboard projets, j'ouvre l'écran avec "?tri=marge_finale&ordre=asc"
    Alors sur le dashboard projets, le tableau liste dans l'ordre "Portail adhérents, Espace client"

  @api
  Scénario: CA-5 ter L'API ne donne aucune marge quand les coûts sont masqués
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Quand sur le dashboard projets, j'appelle l'API
    Alors sur le dashboard projets, la page répond 200
    Et sur le dashboard projets, l'API ne donne aucune marge

  Scénario: CA-6 Le chef de projet est refusé à l'écran et à l'API, et le menu ne propose pas d'entrée
    Soit je suis connecté avec le profil "Camille"
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard projets, la page répond 403
    Quand sur le dashboard projets, j'appelle l'API
    Alors sur le dashboard projets, la page répond 403
    Quand sur le dashboard projets, j'ouvre l'accueil
    Alors sur le dashboard projets, le menu n'a aucune section « Dashboards »

  Scénario: CA-7 Sans projet actif chaque bloc dit « Aucun projet actif », jamais zéro
    Soit je suis connecté avec le profil "Dominique"
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard projets, la page répond 200
    Et sur le dashboard projets, chaque bloc dit "Aucun projet actif"
    Et sur le dashboard projets, aucun chiffre n'est inventé

  @api
  Scénario: Parité : l'API dit la même chose que l'écran
    Soit je suis connecté avec le profil "Dominique"
    Et sur le dashboard projets, le projet "Portail adhérents" de 320 jours vendus a consommé 214 jours avec 146 jours restants et une santé "rouge"
    Quand sur le dashboard projets, j'appelle l'API
    Alors sur le dashboard projets, la page répond 200
    Et sur le dashboard projets, l'API donne 1 projet de dérive "12.50" et de santé "critique"
    Quand sur le dashboard projets, j'ouvre l'écran
    Alors sur le dashboard projets, la ligne "Portail adhérents" dit "+12,5 %"
