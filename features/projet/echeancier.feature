# language: fr
# Story: US-009
Fonctionnalité: Échéancier et alerte de facturation
  Afin de facturer à temps
  En tant que chef de projet
  Je veux suivre l'échéancier prévu, à facturer, facturé et encaissé, et être alerté d'une échéance non facturée

  # Fidélité à la maquette echeancier-projet (clair et sombre) : écarts admis listés dans la fiche US-009.
  # axe-core : Tools/axe-audit.mjs (README, section « Accessibilité »).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 L'échéancier affiche date, montant et statut de chaque échéance
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Commande" de 21600 € prévue à "J-100", "encaissée"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Avancement" de 14400 € prévue à "J-40", "facturée"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Revue" de 14400 € prévue à "J+20", "à facturer"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Solde" de 130 € prévue à "J+60", "prévue"
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors sur l'échéancier, la fiche liste 4 échéances avec une date, un montant et un statut en toutes lettres
    Et sur l'échéancier, l'échéance "Commande" est "Encaissée"
    Et sur l'échéancier, l'échéance "Avancement" est "Facturée"
    Et sur l'échéancier, l'échéance "Revue" est "À facturer"
    Et sur l'échéancier, l'échéance "Solde" est "Prévue"
    Et sur l'échéancier, aucune alerte n'est affichée

  @ecran
  Scénario: CA-2 Une échéance dépassée de 6 jours non facturée crée une alerte orange
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Revue" de 14400 € prévue à "J-6", "à facturer"
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors sur l'échéancier, une alerte "orange" « échéance non facturée » est affichée
    Et sur l'échéancier, l'alerte dit "6 jours pour un seuil à surveiller de 5 jours"
    Et sur l'échéancier, 1 alerte ouverte est enregistrée

  @ecran
  Scénario: CA-3 À 16 jours de retard l'alerte passe rouge, sans en créer une seconde
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Revue" de 14400 € prévue à "J-6", "à facturer"
    Et sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Quand sur l'échéancier, l'échéance "Revue" du projet "Alpha" est reportée à "J-16"
    Et sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors sur l'échéancier, une alerte "rouge" « échéance non facturée » est affichée
    Et sur l'échéancier, 1 alerte ouverte est enregistrée

  @ecran
  Scénario: CA-4 Une échéance facturée en retard n'a aucune alerte et close l'alerte existante
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Revue" de 14400 € prévue à "J-20", "à facturer"
    Et sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Et sur l'échéancier, 1 alerte ouverte est enregistrée
    Quand sur l'échéancier, l'échéance "Revue" du projet "Alpha" est facturée
    Et sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors sur l'échéancier, aucune alerte n'est affichée
    Et sur l'échéancier, 0 alerte ouverte est enregistrée
    Et sur l'échéancier, 1 alerte close est enregistrée

  Scénario: CA-5 Une échéance encaissée sans date de facturation est une anomalie et n'est pas appliquée
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Quand sur l'échéancier, j'importe pour le projet "Alpha" le fichier d'échéances suivant :
      | cle_source | libelle    | date_prevue | montant | statut     | date_facturation |
      | E-1        | Commande   | 2026-09-15  | 21600   | encaissee  |                  |
      | E-2        | Avancement | 2026-12-10  | 14400   | facturee   | 2026-12-11       |
    Alors sur l'échéancier, l'import compte 1 anomalie de type "valeur" sur la ligne 2
    Et sur l'échéancier, la base compte 1 échéance

  Scénario: Rejouer le même fichier ne duplique aucune échéance
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Quand sur l'échéancier, j'importe pour le projet "Alpha" le fichier d'échéances suivant :
      | cle_source | libelle  | date_prevue | montant | statut     | date_facturation |
      | E-1        | Commande | 2026-09-15  | 21600   | a_facturer |                  |
    Et sur l'échéancier, j'importe pour le projet "Alpha" le fichier d'échéances suivant :
      | cle_source | libelle  | date_prevue | montant | statut     | date_facturation |
      | E-1        | Commande | 2026-09-15  | 21600   | facturee   | 2026-09-16       |
    Alors sur l'échéancier, la base compte 1 échéance

  @ecran @api
  Scénario: La fiche et l'API disent la même chose, avec les mêmes droits
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Commande" de 21600 € prévue à "J-100", "encaissée"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Revue" de 14400 € prévue à "J-16", "à facturer"
    Et sur l'échéancier, le projet "Beta" de "alex-cp" existe
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Et sur l'échéancier, j'appelle l'API du projet "Alpha"
    Alors sur l'échéancier, l'API répond 200
    Et sur l'échéancier, la fiche et l'API donnent les mêmes échéances et la même alerte
    Quand sur l'échéancier, j'appelle l'API du projet "Beta"
    Alors sur l'échéancier, l'API répond 404

  @ecran
  Scénario: Une marge masquée retire les montants de l'échéancier, l'alerte reste
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 2 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Revue" de 14400 € prévue à "J-8", "à facturer"
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors sur l'échéancier, une alerte "orange" « échéance non facturée » est affichée
    Et sur l'échéancier, le motif du masquage est affiché sans aucun euro
