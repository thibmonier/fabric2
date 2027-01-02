# language: fr
# Story: US-069
Fonctionnalité: Écarts entre les sources
  Afin de corriger à la source ou d'expliquer un écart avant que le directeur le lise
  En tant qu'administrateur de la plateforme
  Je veux voir le planifié de Float sans temps saisi et le temps saisi sans affectation

  # Fidélité à la maquette ecarts-sources : écarts admis dans la fiche US-069. Écran et API : mêmes handler et même droit (INTEGRATION_ECARTS).

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"
    Et nous sommes le "16/12/2026"
    Et sur les écarts entre sources, un projet "Alpha"

  Scénario: CA-1 Un planifié ferme sans temps saisi est listé avec ses deux valeurs
    Soit sur les écarts entre sources, "Inès" est planifiée "3" jours fermes la semaine du "07/12/2026" sur "Alpha"
    Et je suis connecté avec le profil "Administrateur démo"
    Quand sur les écarts entre sources, j'ouvre l'écran
    Alors sur les écarts entre sources, la page répond 200
    Et sur les écarts entre sources, la liste "planifié sans temps" compte 1 écart
    Et sur les écarts entre sources, la liste "planifié sans temps" dit "3 j"
    Et sur les écarts entre sources, la liste "planifié sans temps" dit "Écart 3 j"
    Et sur les écarts entre sources, la liste "temps sans affectation" compte 0 écart

  Scénario: CA-2 Un temps saisi sans affectation est listé dans l'autre famille
    Soit sur les écarts entre sources, "Hugo" a saisi "2" jours le "08/12/2026" sur "Alpha"
    Et je suis connecté avec le profil "Dominique"
    Quand sur les écarts entre sources, j'ouvre l'écran
    Alors sur les écarts entre sources, la liste "temps sans affectation" compte 1 écart
    Et sur les écarts entre sources, la liste "temps sans affectation" dit "Écart 2 j"

  Scénario: CA-3 Un écart de 0,25 j n'est pas listé et la tolérance est nommée en en-tête
    Soit sur les écarts entre sources, "Inès" est planifiée "0.25" jours fermes la semaine du "07/12/2026" sur "Alpha"
    Et je suis connecté avec le profil "Administrateur démo"
    Quand sur les écarts entre sources, j'ouvre l'écran
    Alors sur les écarts entre sources, l'en-tête nomme la tolérance "Tolérance : 0,5 j"
    Et sur les écarts entre sources, l'écran dit "Aucun écart entre les sources"

  Scénario: CA-4 Sans aucune différence, l'écran le dit sur les 8 dernières semaines
    Soit je suis connecté avec le profil "Administrateur démo"
    Quand sur les écarts entre sources, j'ouvre l'écran
    Alors sur les écarts entre sources, l'écran dit "Aucun écart entre les sources"
    Et sur les écarts entre sources, l'écran dit "Sur les 8 dernières semaines"

  @api
  Scénario: CA-5 Le chef de projet reçoit 404 à l'écran et à l'API, le directeur et l'administrateur lisent
    Soit je suis connecté avec le profil "Camille"
    Quand sur les écarts entre sources, j'ouvre l'écran
    Alors sur les écarts entre sources, la page répond 404
    Quand sur les écarts entre sources, j'appelle l'API
    Alors sur les écarts entre sources, la page répond 404

  @api
  Scénario: Parité : l'API donne les mêmes écarts que l'écran
    Soit sur les écarts entre sources, "Inès" est planifiée "3" jours fermes la semaine du "07/12/2026" sur "Alpha"
    Et sur les écarts entre sources, "Hugo" a saisi "2" jours le "08/12/2026" sur "Alpha"
    Et je suis connecté avec le profil "Dominique"
    Quand sur les écarts entre sources, j'ouvre l'écran
    Alors sur les écarts entre sources, l'API donne les mêmes écarts que l'écran
