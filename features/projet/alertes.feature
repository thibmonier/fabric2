# language: fr
# Story: US-016
Fonctionnalité: Moteur d'alertes et rouge automatique
  Afin de ne jamais laisser un projet en difficulté passer inaperçu
  En tant que chef de projet
  Je veux que les seuils du CDC ouvrent, aggravent et ferment les alertes d'eux-mêmes

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 Un consommé supérieur au budget révisé rend le projet rouge sans analyse du chef de projet
    Soit sur les alertes, le projet "Alpha" de "camille-cp" vendu 100 j, 120 j consommés et 0 j de reste à faire
    Quand sur les alertes, les projets sont recalculés
    Et sur les alertes, j'ouvre la liste des projets
    Alors sur les alertes, le projet "Alpha" est "Critique" dans la liste
    Et sur les alertes, le projet "Alpha" porte « Aucune analyse du chef de projet »

  @api
  Scénario: CA-2 Une dérive de 6 % ouvre une alerte orange
    Soit sur les alertes, le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés et 46 j de reste à faire
    Quand sur les alertes, les projets sont recalculés
    Alors sur les alertes, la liste compte 1 alertes ouvertes dont une de règle "derive_budget"

  @api
  Scénario: CA-3 L'alerte se ferme d'elle-même quand la cause disparaît
    Soit sur les alertes, le projet "Alpha" de "camille-cp" vendu 100 j, 60 j consommés et 46 j de reste à faire
    Et sur les alertes, les projets sont recalculés
    Quand sur les alertes, le reste à faire du projet "Alpha" passe à 30 j
    Et sur les alertes, les projets sont recalculés
    Alors sur les alertes, l'alerte de dérive du projet "Alpha" est close avec sa date

  @api
  Scénario: CA-4 Un statut vert justifié ne masque pas le rouge
    Soit sur les alertes, le projet "Alpha" de "camille-cp" vendu 100 j, 120 j consommés et 0 j de reste à faire
    Et sur les alertes, les projets sont recalculés
    Quand sur les alertes, le chef de projet enregistre un statut vert justifié sur le projet "Alpha"
    Alors sur les alertes, le point enregistré garde le statut affiché "rouge"
