# language: fr
# Story: US-024
Fonctionnalité: Import Float en lecture seule
  Afin d'alimenter les affectations sans jamais écrire dans Float
  En tant qu'administrateur
  Je veux lancer l'import Float et le suivre sur l'écran Imports comme par l'API

  # Jamais d'appel réel : Float est remplacé par un transport simulé (MockHttpClient) qui garde chaque requête reçue.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et sur l'import Float, le référentiel de la source Float est chargé

  @ecran
  Scénario: CA-1 Un import planifié applique les affectations par l'écran
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur l'import Float, Float répond 3 allocations d'une semaine pour la personne "C1" sur le projet "P1"
    Quand sur l'import Float, je lance l'import depuis l'écran Imports
    Alors sur l'import Float, l'écran annonce que l'import est lancé
    Quand sur l'import Float, le worker traite l'import
    Alors l'import est au statut "applique"
    Et sur l'import Float, 3 affectations sont enregistrées pour la semaine du "2027-01-04"
    Et sur l'import Float, l'écran Imports affiche le dernier import appliqué

  @api
  Scénario: CA-1 Le même import par l'API donne le même résultat que par l'écran
    Soit j'ouvre une session API avec le profil "admin"
    Et sur l'import Float, Float répond 3 allocations d'une semaine pour la personne "C1" sur le projet "P1"
    Quand sur l'import Float, je lance l'import par l'API
    Alors la réponse a le statut 202
    Quand sur l'import Float, le worker traite l'import
    Alors l'import est au statut "applique"
    Et sur l'import Float, 3 affectations sont enregistrées pour la semaine du "2027-01-04"
    Et sur l'import Float, l'API de suivi donne la source "API Float" et le statut "applique"

  @api
  Scénario: CA-2 Une personne Float inconnue devient une anomalie
    Soit j'ouvre une session API avec le profil "admin"
    Et sur l'import Float, Float répond une allocation pour la personne "F999" sur le projet "P1"
    Quand sur l'import Float, je lance l'import par l'API
    Et sur l'import Float, le worker traite l'import
    Alors sur l'import Float, une anomalie de type "identifiant_inconnu" est enregistrée
    Et sur l'import Float, 0 affectation est enregistrée

  @api
  Scénario: CA-3 Plus de 200 affectations : toutes les pages sont lues
    Soit j'ouvre une session API avec le profil "admin"
    Et sur l'import Float, Float répond 250 allocations réparties sur 2 pages
    Quand sur l'import Float, je lance l'import par l'API
    Et sur l'import Float, le worker traite l'import
    Alors sur l'import Float, Float a reçu les pages 1 et 2
    Et sur l'import Float, 250 affectations sont enregistrées

  @api
  Scénario: CA-4 Seules des requêtes GET atteignent Float
    Soit j'ouvre une session API avec le profil "admin"
    Et sur l'import Float, Float répond 250 allocations réparties sur 2 pages
    Quand sur l'import Float, je lance l'import par l'API
    Et sur l'import Float, le worker traite l'import
    Alors sur l'import Float, toutes les requêtes reçues par Float sont des GET

  Plan du Scénario: CA-4 Un verbe autre que GET est bloqué avant l'envoi
    Quand sur l'import Float, une requête "<verbe>" vers Float est tentée
    Alors sur l'import Float, la requête est refusée avant l'envoi
    Et sur l'import Float, aucune requête n'a atteint Float

    Exemples:
      | verbe  |
      | POST   |
      | PUT    |
      | PATCH  |
      | DELETE |

  @ecran
  Scénario: CA-5 Un jeton refusé rejette l'import, sans fuite, et l'échec est visible sur l'écran Imports
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur l'import Float, Float refuse le jeton avec une erreur 401
    Quand sur l'import Float, je lance l'import depuis l'écran Imports
    Et sur l'import Float, le worker traite l'import
    Alors l'import est au statut "rejete"
    Et sur l'import Float, 0 affectation est enregistrée
    Et sur l'import Float, l'écran Imports affiche l'échec de la source Float
    Et sur l'import Float, le jeton n'apparaît ni dans le journal ni à l'écran

  @api
  Scénario: CA-5 Le même échec est visible par l'API de suivi
    Soit j'ouvre une session API avec le profil "admin"
    Et sur l'import Float, Float refuse le jeton avec une erreur 401
    Quand sur l'import Float, je lance l'import par l'API
    Et sur l'import Float, le worker traite l'import
    Alors sur l'import Float, l'API de suivi donne la source "API Float" et le statut "rejete"
    Et sur l'import Float, le jeton n'apparaît ni dans le journal ni à l'écran

  # US-043 : import simulé sur le jeu fictif de demo, puis sonde des connecteurs (transports simulés, jamais d'appel réel).
  Scénario: US-043 CA-1 et CA-2 L'import simulé du jeu de demo n'a que l'anomalie volontaire
    Soit sur l'import Float de demo, le jeu fictif et ses correspondances Float sont chargés
    Quand sur l'import Float de demo, l'import simulé est lancé
    Alors sur l'import Float de demo, l'import est appliqué avec une seule anomalie "identifiant_inconnu"
    Et sur l'import Float de demo, les autres allocations sont visibles dans le staffing

  Scénario: US-043 CA-3 La sonde indique l'état de chaque connecteur sans secret
    Quand sur la sonde des connecteurs, je lance la vérification avec Float qui répond 200 et Anthropic non configuré
    Alors sur la sonde des connecteurs, la sortie indique "joignable"
    Et sur la sonde des connecteurs, la sortie indique "non configuré"
    Et sur la sonde des connecteurs, aucun jeton ni aucune clé n'apparaît en sortie

  Scénario: US-043 CA-3 Un jeton refusé est signalé avec son statut
    Quand sur la sonde des connecteurs, je lance la vérification avec Float qui répond 401 et Anthropic non configuré
    Alors sur la sonde des connecteurs, la sortie indique "refusé (401)"
    Et sur la sonde des connecteurs, aucun jeton ni aucune clé n'apparaît en sortie

  Scénario: US-043 CA-4 Sans clé la sonde ne fait aucun appel
    Quand sur la sonde des connecteurs, je lance la vérification sans aucune clé
    Alors sur la sonde des connecteurs, la sortie indique "non configuré"
    Et sur la sonde des connecteurs, aucun appel réseau n'a été fait

  Scénario: US-052 CA-1 Un refus de facturation est distingué d'un service injoignable
    Quand sur la sonde des connecteurs, je lance la vérification avec Float qui répond 200 et Anthropic qui refuse la facturation en citant la clé
    Alors sur la sonde des connecteurs, la sortie indique "refusé : facturation"
    Et sur la sonde des connecteurs, la sortie n'indique pas "injoignable"
    Et sur la sonde des connecteurs, aucun jeton ni aucune clé n'apparaît en sortie

  Scénario: US-052 CA-2 Une autre erreur 400 reste injoignable
    Quand sur la sonde des connecteurs, je lance la vérification avec Float qui répond 200 et Anthropic qui répond une erreur 400 sans rapport
    Alors sur la sonde des connecteurs, la sortie indique "injoignable (400)"

  @ecran
  Scénario: US-053 CA-3 La carte Float passe à « En cours » et se met à jour sans recharger la page
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur l'import Float, Float répond 3 allocations d'une semaine pour la personne "C1" sur le projet "P1"
    Quand sur l'import Float, je lance l'import depuis l'écran Imports
    Alors sur l'import Float, l'écran annonce que l'import est lancé
    Quand sur les constats mineurs, j'ouvre l'écran Imports
    Alors sur les constats mineurs, le bouton de la carte Float indique « En cours » et la carte se rafraîchit seule
    Quand sur l'import Float, le worker traite l'import
    Et sur les constats mineurs, j'ouvre l'écran Imports
    Alors sur les constats mineurs, la carte Float ne se rafraîchit plus et le bouton est de nouveau actif
