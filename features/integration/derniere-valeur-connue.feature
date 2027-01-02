# language: fr
# Story: US-068
Fonctionnalité: Dernière valeur connue d'une source indisponible
  Afin de ne pas perdre mes écrans quand un import échoue ou qu'un export n'arrive pas
  En tant que directeur de projets
  Je veux voir la dernière valeur connue d'une source, clairement signalée

  # Jamais d'appel réseau : les imports sont posés en base, l'horloge est figée au 16/12/2026 à 10:00 et seul le service Horloge donne l'heure.

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  Scénario: CA-1 Un import en échec après un import réussi garde la dernière valeur avec un bandeau
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" a un import "applique" "2026-12-14 06:00"
    Et sur la fraîcheur, la source "Float" a un import "rejete" "-1 hour"
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, le bandeau dit "Valeurs au 14/12 à 06:00 : la source Float est indisponible"
    Et sur la fraîcheur, la mention dit "Float : 14/12 06:00"
    Et sur la fraîcheur, la mention dit "Source indisponible"

  Scénario: CA-2 Seul le libellé de la source indisponible porte l'avertissement
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" a un import "applique" "2026-12-14 06:00"
    Et sur la fraîcheur, la source "Float" a un import "rejete" "-1 hour"
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, le bandeau ne nomme pas "Everwin est indisponible"
    Et sur la fraîcheur, la mention de "Everwin" ne dit pas "indisponible"
    Et sur la fraîcheur, la mention de "Float" dit "indisponible"

  Scénario: CA-2 Deux sources indisponibles gardent chacune leur date
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "2026-12-11 06:00"
    Et sur la fraîcheur, la source "Float" a un import "applique" "2026-12-14 06:00"
    Et sur la fraîcheur, la source "Float" a un import "rejete" "-1 hour"
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, le bandeau dit "Deux sources sont indisponibles : valeurs au 11/12 (Everwin) et au 14/12 (Float)"

  Scénario: CA-1 Aucun import depuis 48 heures ouvrées suffit à rendre la source indisponible
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" a un import "applique" "2026-12-11 06:00"
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, le bandeau dit "Valeurs au 11/12 à 06:00 : la source Float est indisponible"
    Et sur la fraîcheur, le bandeau dit "Aucun import de Float depuis 48 heures ouvrées"

  Scénario: Le week-end ne compte pas dans les 48 heures ouvrées
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" a un import "applique" "2026-12-14 10:00"
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, aucun bandeau n'est affiché

  Scénario: CA-3 Un import réussi fait disparaître l'avertissement
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" a un import "applique" "2026-12-14 06:00"
    Et sur la fraîcheur, la source "Float" a un import "rejete" "-2 hours"
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, le bandeau dit "la source Float est indisponible"
    Quand sur la fraîcheur, la source "Float" a un import "applique" "-1 minute"
    Et sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, aucun bandeau n'est affiché
    Et sur la fraîcheur, la mention ne dit pas "indisponible"

  Scénario: CA-4 Une source qui n'a jamais livré de données renvoie vers Imports, jamais zéro
    Soit je suis connecté avec le profil "Administrateur démo"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" n'a jamais rien livré
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, le bandeau dit "Aucune donnée importée depuis Float"
    Et sur la fraîcheur, le bandeau renvoie vers les imports

  Scénario: CA-4 Un profil sans droit d'import n'a pas de lien mais garde le message
    Soit je suis connecté avec le profil "Dominique"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" n'a jamais rien livré
    Quand sur la fraîcheur, j'ouvre "/accueil"
    Alors sur la fraîcheur, le bandeau dit "Aucune donnée importée depuis Float"
    Et sur la fraîcheur, le bandeau ne renvoie pas vers les imports

  @api
  Scénario: CA-5 L'API dit que la source est indisponible, sa dernière valeur et la raison
    Soit je suis connecté avec le profil "Camille"
    Et sur la fraîcheur, la source "Everwin" a un import "applique" "-1 hour"
    Et sur la fraîcheur, la source "Float" a un import "applique" "2026-12-14 06:00"
    Et sur la fraîcheur, la source "Float" a un import "rejete" "-1 hour"
    Quand sur la fraîcheur, j'appelle l'API
    Alors sur la fraîcheur, l'API donne pour "Float" indisponible avec la raison "import_en_echec" et la dernière valeur du "2026-12-14"
    Et sur la fraîcheur, l'API donne pour "Everwin" disponible
