# language: fr
# Story: US-022
Fonctionnalité: Graphiques lisibles avec tableau de données
  Afin de lire les tendances
  En tant que directeur de La Fabrique
  Je veux des graphiques clairs, une option sombre et un tableau de données accessible

  # Le rendu ECharts lui-même se vérifie dans le navigateur (README, section « Accessibilité » : Tools/axe-audit.mjs) ;
  # ici, le HTML rendu par le serveur : tableau de données, options du graphique, attributs de thème.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Dominique"

  @ecran
  Scénario: CA-1 En thème sombre, un graphique est clair par défaut
    Soit j'ai choisi le thème sombre à l'écran
    Et sur la fiche graphique, un projet "Alpha" de "camille-cp" avec trois semaines de temps et 10 j de reste à faire
    Quand sur la fiche graphique, j'ouvre le projet "Alpha"
    Alors sur la fiche graphique, le graphique est clair
    Et sur la fiche graphique, l'option "Graphiques sombres" est proposée

  @ecran
  Scénario: CA-2 L'option graphiques sombres passe le graphique en sombre et le choix est conservé
    Soit j'ai choisi le thème sombre à l'écran
    Et sur la fiche graphique, un projet "Alpha" de "camille-cp" avec trois semaines de temps et 10 j de reste à faire
    Quand sur la fiche graphique, j'ouvre le projet "Alpha"
    Et sur la fiche graphique, j'active l'option "Graphiques sombres"
    Alors sur la fiche graphique, le graphique est sombre
    Quand sur la fiche graphique, j'ouvre le projet "Alpha"
    Alors sur la fiche graphique, le graphique est sombre

  @ecran
  Scénario: CA-3 La version tableau porte toutes les valeurs du graphique
    Soit sur la fiche graphique, un projet "Alpha" de "camille-cp" avec trois semaines de temps et 10 j de reste à faire
    Quand sur la fiche graphique, j'ouvre le projet "Alpha"
    Alors sur la fiche graphique, le tableau de données porte toutes les valeurs du graphique
    Et sur la fiche graphique, le tableau de données a une légende et des en-têtes de colonnes

  @ecran
  Scénario: CA-4 Le tracé tient 3 pour 1 sur le fond dans chaque thème
    Alors sur la fiche graphique, le contraste du tracé sur le fond est d'au moins 3 pour 1 en graphiques clairs et sombres

  @ecran
  Scénario: CA-5 Sans JavaScript le tableau de données reste lisible
    Soit sur la fiche graphique, un projet "Alpha" de "camille-cp" avec trois semaines de temps et 10 j de reste à faire
    Quand sur la fiche graphique, j'ouvre le projet "Alpha"
    Alors sur la fiche graphique, le tableau de données est affiché dans le HTML sans JavaScript

  @ecran
  Scénario: Sans aucun temps importé, la carte dit pourquoi il n'y a pas de graphique
    Soit sur la fiche graphique, un projet "Vide" de "camille-cp" sans aucun temps
    Quand sur la fiche graphique, j'ouvre le projet "Vide"
    Alors sur la fiche graphique, la carte est en état vide et dit qu'aucun temps n'est importé
