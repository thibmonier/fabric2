# language: fr
# Story: US-035
Fonctionnalité: Accueils du chef de projet et du directeur conformes aux maquettes
  Afin de voir d'emblée où en sont mes projets
  En tant que chef de projet ou directeur de projets
  Je veux un accueil avec les chiffres déjà calculables et des états vides honnêtes pour le reste

  # Alertes, « À faire », facturé, temps saisis, décisions, intercontrat, staffing et finance : états vides (données absentes aujourd'hui).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Un chef de projet avec 3 projets voit le titre, les KPI agrégés et « Mes projets »
    Soit je suis connecté avec le profil "Camille"
    Et le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés, 50 j de reste à faire
    Et le projet "Bravo" de "camille-cp" vendu 100 j, 50 j consommés, 55 j de reste à faire
    Et le projet "Charlie" de "camille-cp" vendu 100 j, 40 j consommés, 55 j de reste à faire
    Quand j'ouvre l'accueil
    Alors le titre de l'accueil est "Aucune alerte sur vos 3 projets"
    Et la carte "derive" affiche "+3,33 %"
    Et la carte "derive" dit "310,00 j à terminaison pour 300,00 j vendus"
    Et le tableau "mes-projets" compte 3 projets

  @ecran
  Scénario: CA-2 Sans alerte disponible, la section dit « Aucune alerte » sans chiffre inventé
    Soit je suis connecté avec le profil "Camille"
    Et le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés, 50 j de reste à faire
    Quand j'ouvre l'accueil
    Alors la section "alertes" dit "Aucune alerte"
    Et la section "alertes" ne contient aucune entrée
    Et la section "a-faire" dit "Rien à faire pour le moment"
    Et la carte "facture" n'affiche aucune valeur
    Et la carte "temps-saisis" n'affiche aucune valeur

  @ecran
  Scénario: CA-3 Un projet à marge masquée est exclu des KPI de marge et la note le dit
    Soit je suis connecté avec le profil "Camille"
    Et le projet "Alpha" de "camille-cp" valorisé à 2 personnes
    Quand j'ouvre l'accueil
    Alors la carte "marge" n'affiche aucune valeur
    Et la carte "marge" dit "1 projet à marge masquée exclu"
    Et l'accueil n'a pas la carte "marge-perdue"

  @ecran
  Scénario: Le directeur voit tous les projets, ses KPI calculables et des états vides pour le reste
    Soit je suis connecté avec le profil "Dominique"
    Et le projet "Alpha" de "alex-cp" vendu 100 j, 60 j consommés, 50 j de reste à faire
    Et le projet "Bravo" de "camille-cp" vendu 100 j, 50 j consommés, 55 j de reste à faire
    Quand j'ouvre l'accueil
    Alors le titre de l'accueil est "2 projets dans le portefeuille"
    Et la carte "derive" affiche "+7,50 %"
    Et la carte "marge-perdue" n'affiche aucune valeur
    Et la carte "decisions" affiche "0"
    Et la partie "decisions" de l'accueil dit "Aucune décision à prendre"
    Et la partie "staffing" de l'accueil dit "Aucune donnée de staffing"
    Et la partie "finance" de l'accueil dit "Aucune donnée de finance"
