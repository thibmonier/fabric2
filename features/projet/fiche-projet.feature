# language: fr
# Story: US-032
Fonctionnalité: Fiche projet conforme à la maquette
  Afin de lire l'état de mon projet d'un coup d'œil
  En tant que chef de projet
  Je veux une fiche avec en-tête, cartes KPI et calcul de la marge

  # CA-5 (fidélité, thèmes clair et sombre) : comparaison côte à côte, écarts listés dans la fiche US-032 ;
  # axe-core : Tools/axe-audit.mjs (README, section « Accessibilité »).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et je suis connecté avec le profil "Camille"

  @ecran
  Scénario: CA-1 En-tête et cartes KPI avec la note consommé + restant pour vendu
    Soit un projet "Alpha" de "camille-cp" valorisé à 6 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors l'en-tête de la fiche donne le client, le type et le chef de projet
    Et la fiche montre les cartes "Atterrissage", "Marge à terminaison", "Facturé" et "Avancement"
    Et la carte de la fiche "Atterrissage" affiche "80 j"
    Et la note de la carte "Atterrissage" contient "60 jours consommés + 20 jours restants, pour 135 jours vendus"
    Et la carte de la fiche "Marge à terminaison" affiche "58,0 %"
    Et la carte de la fiche "Facturé" affiche "Aucune échéance"
    Et le point hebdomadaire est une action qui ouvre le point du projet
    Et la page ne contient pas "style="

  @ecran
  Scénario: CA-2 Le calcul de la marge donne contrat, coût du consommé, coût du reste et marge
    Soit un projet "Alpha" de "camille-cp" valorisé à 6 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors la ligne "montant-contrat" du calcul de la marge affiche "100 000 €"
    Et la ligne "cout-consomme" du calcul de la marge affiche "−24 000 €"
    Et la ligne "cout-reste-a-faire" du calcul de la marge affiche "−8 000 €"
    Et la ligne "marge" du calcul de la marge affiche "58 000 € · 58,0 %"

  @ecran
  Scénario: CA-3 Une marge masquée affiche « Masquée » et le motif, sans aucun euro
    Soit un projet "Alpha" de "camille-cp" valorisé à 2 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors la carte de la fiche "Marge à terminaison" affiche "Masquée"
    Et le motif du masquage est affiché
    Et le HTML de la fiche ne contient aucun euro

  @ecran
  Scénario: CA-4 La formule d'une carte se déplie avec ses termes
    Soit un projet "Alpha" de "camille-cp" valorisé à 6 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors le détail "atterrissage" affiche la formule "consomme + reste_a_faire"
    Et le détail "atterrissage" affiche le terme "consomme" à "60,00 j"

  # US-040 CA-3 : l'indicateur « Facturé » est alimenté par l'échéancier.
  @ecran
  Scénario: US-040 CA-3 « Facturé » donne le montant facturé et sa part du contrat
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 6 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Commande" de 20000 € prévue à "J-100", "encaissée"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Avancement" de 30000 € prévue à "J-40", "facturée"
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Solde" de 50000 € prévue à "J+60", "prévue"
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors la carte de la fiche "Facturé" affiche "50 000 €"
    Et la note de la carte "Facturé" contient "50 % du contrat de 100 000 €"

  @ecran
  Scénario: US-040 CA-3 « Facturé » est masqué comme la marge, sans euro ni part du contrat
    Soit sur l'échéancier, le projet "Alpha" de "camille-cp" valorisé à 2 personnes
    Et sur l'échéancier, le projet "Alpha" a l'échéance "Commande" de 20000 € prévue à "J-100", "encaissée"
    Quand sur l'échéancier, j'ouvre la fiche du projet "Alpha"
    Alors la carte de la fiche "Facturé" affiche "Masqué"
    Et le HTML de la fiche ne contient aucun euro


  # US-045 : la ligne « Marge à terminaison » du calcul de la marge donne le montant en euros puis le pourcentage.
  @ecran
  Scénario: US-045 CA-1 La marge à terminaison donne le montant en euros puis le pourcentage
    Soit un projet "Alpha" de "camille-cp" valorisé à 6 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors la ligne "marge" du calcul de la marge affiche "58 000 € · 58,0 %"

  @ecran
  Scénario: US-045 CA-2 Une marge masquée n'affiche ni montant ni pourcentage
    Soit un projet "Alpha" de "camille-cp" valorisé à 2 personnes, montant 100000, coût prévu 70000, achats 10000
    Quand j'ouvre la fiche du projet "Alpha"
    Alors la carte de la fiche "Marge à terminaison" affiche "Masquée"
    Et le HTML de la fiche ne contient aucun euro
