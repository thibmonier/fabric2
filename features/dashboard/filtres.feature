# language: fr
# Story: US-058
Fonctionnalité: Filtres des trois dashboards
  Afin de comparer un client, un type de projet ou un chef de projet
  En tant que directeur de projets
  Je veux filtrer Projets, Staffing et Finance et voir les totaux suivre le filtre

  # Les filtres vivent dans l'adresse, sans mémorisation. Écran et API passent par les mêmes handlers.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et sur les filtres, le projet "Portail adhérents" du client "Mutuelle Armor", de type "forfait", piloté par "camille-cp", a 100 jours vendus, 50 consommés et 60 restants
    Et sur les filtres, le projet "Extranet prestataires" du client "Groupe Valmer", de type "regie", piloté par "alex-cp", a 80 jours vendus, 20 consommés et 60 restants

  Scénario: CA-1 Le dashboard Projets ne porte que les projets du client filtré
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les filtres, j'ouvre "/dashboard/projets?client={client:Mutuelle Armor}"
    Alors sur les filtres, la page répond 200
    Et sur les filtres, le tableau des projets liste "Portail adhérents"
    Et sur les filtres, les filtres actifs sont "Client : Mutuelle Armor"
    Et sur les filtres, le résumé dit "1 projet"

  Scénario: CA-1 bis Sans filtre, tous les projets actifs sont listés et aucune puce n'est affichée
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les filtres, j'ouvre "/dashboard/projets"
    Alors sur les filtres, le tableau des projets liste "Extranet prestataires, Portail adhérents"
    Et sur les filtres, aucun filtre n'est actif

  Scénario: CA-2 Finance combine période, client et chef de projet et l'adresse les conserve
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les filtres, j'ouvre "/finance?periode=trimestre&client={client:Groupe Valmer}&chefProjet=alex-cp"
    Alors sur les filtres, la page répond 200
    Et sur les filtres, le tableau de Finance liste "Extranet prestataires"
    Et sur les filtres, les filtres actifs sont "Période : Trimestre, Client : Groupe Valmer, Chef de projet : Alex"
    Et sur les filtres, la période "trimestre" est sélectionnée

  Scénario: CA-3 Staffing par client ne garde que les personnes affectées à ses projets
    Soit je suis connecté avec le profil "Dominique"
    Et sur les filtres, "Julie" de profil "dev_back" est affecté 3 jours par semaine au projet "Portail adhérents"
    Et sur les filtres, "Paul" de profil "qa" est affecté 4 jours par semaine au projet "Extranet prestataires"
    Quand sur les filtres, j'ouvre "/staffing?client={client:Mutuelle Armor}"
    Alors sur les filtres, le résumé dit "1 personne"
    Et sur les filtres, les filtres actifs sont "Client : Mutuelle Armor"

  Scénario: CA-4 Un filtre sans résultat le dit avec un lien de réinitialisation
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les filtres, j'ouvre "/dashboard/projets?sante=critique&type=regie"
    Alors sur les filtres, le bloc « Aucun résultat pour ce filtre » propose de réinitialiser les filtres
    Et sur les filtres, aucun chiffre n'est affiché à la place des données

  Scénario: CA-4 bis Finance et Staffing disent aussi qu'aucun résultat ne correspond
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les filtres, j'ouvre "/finance?chefProjet=robin-cp"
    Alors sur les filtres, le bloc « Aucun résultat pour ce filtre » propose de réinitialiser les filtres
    Quand sur les filtres, j'ouvre "/staffing?client={client:Groupe Valmer}"
    Alors sur les filtres, le bloc « Aucun résultat pour ce filtre » propose de réinitialiser les filtres

  Scénario: CA-5 Une valeur hors liste s'affiche avec un message de filtre, jamais une 404
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les filtres, j'ouvre "/dashboard/projets?type=tma"
    Alors sur les filtres, la page dit que le filtre est inconnu et propose de réinitialiser
    Quand sur les filtres, j'ouvre "/finance?periode=siecle"
    Alors sur les filtres, la page dit que le filtre est inconnu et propose de réinitialiser
    Quand sur les filtres, j'ouvre "/staffing?horizon=999"
    Alors sur les filtres, la page dit que le filtre est inconnu et propose de réinitialiser

  @api
  Scénario: CA-5 bis Une valeur hors liste est refusée par l'API en 422 sur les trois dashboards
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les filtres, j'appelle "/api/v1/bu/projets?type=tma"
    Alors sur les filtres, la page répond 422
    Quand sur les filtres, j'appelle "/api/v1/bu/staffing?client=pas-un-identifiant"
    Alors sur les filtres, la page répond 422
    Quand sur les filtres, j'appelle "/api/v1/bu/finance?chefProjet=x'y"
    Alors sur les filtres, la page répond 422

  @api
  Scénario: CA-6 Un même filtre donne les mêmes projets sur l'écran et sur l'API
    Soit je suis connecté avec le profil "Dominique"
    Quand sur les filtres, j'ouvre "/dashboard/projets?type=regie"
    Et sur les filtres, j'appelle "/api/v1/bu/projets?type=regie"
    Alors sur les filtres, l'écran et l'API donnent les mêmes projets
