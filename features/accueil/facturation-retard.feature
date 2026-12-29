# language: fr
# Story: US-039
Fonctionnalité: Carte « Facturation en retard » de l'accueil du directeur
  Afin de voir d'un coup d'œil ce qui reste à facturer
  En tant que directeur de projets
  Je veux le montant et l'ancienneté des échéances non facturées sur mon accueil

  # Fidélité à la maquette accueil-directeur-alimente (clair et sombre) : écarts admis listés dans la fiche US-039.
  # axe-core, thèmes clair et sombre : Tools/axe-audit.mjs (README, section « Accessibilité »).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Le montant cumulé et la plus ancienne échéance sont affichés
    Soit je suis connecté avec le profil "Dominique"
    Et sur l'accueil du directeur, le projet "TMA catalogue" de "alex-cp" existe
    Et sur l'accueil du directeur, le projet "TMA catalogue" a une échéance "Revue" de 14400 € non facturée depuis 8 jours, en alerte
    Quand sur l'accueil du directeur, j'ouvre l'accueil
    Alors sur l'accueil du directeur, la carte dit "14 400 €"
    Et sur l'accueil du directeur, la carte dit "1 échéance · 8 jours de retard"
    Et sur l'accueil du directeur, la carte dit "TMA catalogue, la plus ancienne"
    Et sur l'accueil du directeur, la carte mène à l'échéancier du projet "TMA catalogue"

  @ecran
  Scénario: CA-2 Rien en retard
    Soit je suis connecté avec le profil "Dominique"
    Quand sur l'accueil du directeur, j'ouvre l'accueil
    Alors sur l'accueil du directeur, la carte dit "Aucune facturation en retard"
    Et sur l'accueil du directeur, la carte ne dit pas "prochain sprint"

  @ecran
  Scénario: CA-3 Une échéance qui vient d'être facturée n'est plus comptée
    Soit je suis connecté avec le profil "Dominique"
    Et sur l'accueil du directeur, le projet "TMA catalogue" de "alex-cp" existe
    Et sur l'accueil du directeur, le projet "TMA catalogue" a une échéance "Revue" de 14400 € non facturée depuis 8 jours, en alerte
    Et sur l'accueil du directeur, l'échéance "Revue" du projet "TMA catalogue" vient d'être facturée
    Quand sur l'accueil du directeur, j'ouvre l'accueil
    Alors sur l'accueil du directeur, la carte dit "Aucune facturation en retard"

  @ecran
  Scénario: CA-4 Le chef de projet n'a pas cette carte
    Soit je suis connecté avec le profil "Camille"
    Et sur l'accueil du directeur, le projet "TMA catalogue" de "camille-cp" existe
    Et sur l'accueil du directeur, le projet "TMA catalogue" a une échéance "Revue" de 14400 € non facturée depuis 8 jours, en alerte
    Quand sur l'accueil du directeur, j'ouvre l'accueil
    Alors sur l'accueil du directeur, la carte n'est pas affichée
