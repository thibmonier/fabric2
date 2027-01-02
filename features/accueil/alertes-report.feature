# language: fr
# Story: US-054
Fonctionnalité: Accuser réception d'une alerte ou la reporter
  Afin de traiter une alerte plus tard sans la perdre de vue
  En tant que chef de projet
  Je veux accuser réception ou reporter une alerte, et la voir revenir à la date ou si elle s'aggrave

  # L'horloge est figée au 16/12/2026 à 10:00. Les mêmes handlers et les mêmes droits servent l'écran et l'API.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 Accuser réception garde l'alerte dans la liste, marquée accusée
    Soit sur le report des alertes, une alerte "orange" ouverte sur un projet de "camille-cp"
    Quand sur le report des alertes, j'accuse réception depuis la liste
    Alors sur le report des alertes, la liste dit de l'alerte "Accusée par moi le 16/12"

  @ecran @api
  Scénario: CA-2 Reporter une alerte la retire de la liste et la range sous « Reportées » (parité écran et API)
    Soit sur le report des alertes, une alerte "orange" ouverte sur un projet de "camille-cp"
    Quand sur le report des alertes, je reporte l'alerte au "2026-12-21" depuis son détail
    Alors sur le report des alertes, la liste n'affiche plus l'alerte
    Et sur le report des alertes, l'onglet des reportées montre l'alerte avec le retour le "21/12"
    Et sur le report des alertes, l'API des alertes reportées donne le même retour le "2026-12-21"

  @ecran
  Scénario: CA-3 À la date dite l'alerte revient avec la mention « de retour »
    Soit sur le report des alertes, une alerte "orange" ouverte sur un projet de "camille-cp"
    Et sur le report des alertes, l'alerte est reportée jusqu'au "2026-12-15" alors qu'elle était "orange"
    Quand sur le report des alertes, j'ouvre la liste des alertes
    Alors sur le report des alertes, la liste dit de l'alerte "Reportée jusqu'au 15/12, de retour"

  @ecran
  Scénario: CA-4 Une alerte aggravée revient et garde « Aggravée depuis le report »
    Soit sur le report des alertes, une alerte "rouge" ouverte sur un projet de "camille-cp"
    Et sur le report des alertes, l'alerte est reportée jusqu'au "2026-12-25" alors qu'elle était "orange"
    Quand sur le report des alertes, j'ouvre la liste des alertes
    Alors sur le report des alertes, la liste dit de l'alerte "Aggravée depuis le report"

  @ecran
  Scénario: CA-5 Une date à plus de 30 jours est refusée sur le champ
    Soit sur le report des alertes, une alerte "orange" ouverte sur un projet de "camille-cp"
    Quand sur le report des alertes, je reporte l'alerte au "2027-03-05" depuis son détail
    Alors sur le report des alertes, le report est refusé avec le message "entre demain et dans 30 jours"

  @ecran @api
  Scénario: CA-6 Le projet d'un autre chef de projet est introuvable par l'écran comme par l'API
    Soit sur le report des alertes, une alerte "orange" ouverte sur un projet de "alex-cp"
    Quand sur le report des alertes, je tente d'accuser réception par l'écran puis par l'API
    Alors sur le report des alertes, l'écran et l'API refusent avec le statut "404"
