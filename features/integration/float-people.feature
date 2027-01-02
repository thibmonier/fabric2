# language: fr
# Story: US-067
Fonctionnalité: Import de l'export CSV « people » de Float par l'écran Imports
  Afin d'alimenter les affectations et les absences sans jeton d'API
  En tant qu'administrateur
  Je veux déposer l'export de Float, voir ce qu'il contient et suivre son import

  # Jamais d'appel réel : seuls les exports fictifs de fixtures/float-people sont lus (noms inventés).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et sur l'import CSV Float, le référentiel fictif est chargé
    Et je suis connecté avec le profil "Administrateur démo"

  @ecran
  Scénario: CA-1 Le dépôt lit l'organisation, la date d'export et les semaines
    Quand sur l'import CSV Float, je dépose l'export "export-fictif.csv"
    Alors sur l'import CSV Float, le résumé indique l'organisation "Atelier Fictif"
    Et sur l'import CSV Float, le résumé indique la date d'export "02/01/2027 à 10:21"
    Et sur l'import CSV Float, le résumé indique la période "12 semaines · du lundi 28/12/2026 au dimanche 21/03/2027"
    Et sur l'import CSV Float, le résumé compte 3 personnes, 4 affectations et 2 absences

  @ecran
  Scénario: CA-2 et CA-3 Un seul dépôt lance les imports des affectations puis des absences
    Quand sur l'import CSV Float, je dépose l'export "export-fictif.csv"
    Alors sur l'import CSV Float, 2 imports sont en attente, affectations puis absences
    Quand sur l'import CSV Float, le worker traite les deux imports
    Alors sur l'import CSV Float, 3 affectations et 2 absences sont enregistrées
    Et sur l'import CSV Float, le résumé indique que les deux imports sont appliqués
    Et sur l'import CSV Float, aucun motif ni note d'absence n'est affiché

  @ecran
  Scénario: CA-4 et CA-5 Les écarts sont signalés sans bloquer les autres lignes
    Quand sur l'import CSV Float, je dépose l'export "export-fictif.csv"
    Et sur l'import CSV Float, le worker traite les deux imports
    Alors sur l'import CSV Float, le résumé signale 1 total planifié incohérent
    Et sur l'import CSV Float, le résumé signale 1 personne ou projet à rattacher avec un lien vers Correspondances
    Et sur l'import CSV Float, 3 affectations et 2 absences sont enregistrées

  @ecran
  Scénario: CA-6 Un export rejoué à l'identique ne change rien
    Quand sur l'import CSV Float, je dépose l'export "export-sans-anomalie.csv"
    Et sur l'import CSV Float, le worker traite les deux imports
    Et sur l'import CSV Float, je dépose de nouveau l'export "export-sans-anomalie.csv"
    Alors sur l'import CSV Float, l'écran annonce un rejeu sans changement
    Et sur l'import CSV Float, aucun import n'est en attente
    Et sur l'import CSV Float, 2 affectations et 0 absence sont enregistrées

  @ecran
  Scénario: CA-7 Un fichier sans l'en-tête attendu est refusé avant toute écriture
    Quand sur l'import CSV Float, je dépose l'export "export-sans-entete.csv"
    Alors sur l'import CSV Float, le dépôt est refusé avec le statut 422
    Et sur l'import CSV Float, le refus annonce "Fichier refusé : aucune donnée importée"
    Et sur l'import CSV Float, aucun import n'est enregistré

  @ecran
  Scénario: CA-7 Une ligne fautive est nommée sans reproduire son contenu
    Quand sur l'import CSV Float, je dépose l'export "export-heures-illisibles.csv"
    Alors sur l'import CSV Float, le dépôt est refusé avec le statut 422
    Et sur l'import CSV Float, le refus nomme la ligne 7 sans la reproduire
    Et sur l'import CSV Float, aucun import n'est enregistré

  @ecran
  Scénario: CA-7 Un import du même type déjà en cours bloque le dépôt
    Quand sur l'import CSV Float, je dépose l'export "export-fictif.csv"
    Et sur l'import CSV Float, je dépose de nouveau l'export "export-sans-anomalie.csv"
    Alors sur l'import CSV Float, le dépôt est refusé avec le statut 409
