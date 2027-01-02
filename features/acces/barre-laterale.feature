# language: fr
# Story: US-028
Fonctionnalité: Barre latérale conforme aux maquettes
  Afin de naviguer comme dans les maquettes
  En tant qu'utilisateur de l'application
  Je veux une barre latérale avec icônes et entrées adaptées à mon rôle

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Menu du chef de projet
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors la barre latérale propose les entrées "Accueil, Projets, Fiche projet, Staffing, Point hebdomadaire"
    Et chaque entrée de la barre latérale porte une icône
    Et l'entrée active de la barre latérale est "Accueil"
    Quand j'ouvre l'écran "/projets"
    Alors l'entrée active de la barre latérale est "Projets"

  @ecran
  Scénario: CA-2 Menu de l'administrateur et menu du chef de projet
    Quand je choisis le profil "Administrateur démo" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors la section d'administration de la barre latérale propose "Imports, Correspondances"
    Et la barre latérale propose les entrées "Accueil, Projets"
    Quand je me déconnecte
    Et je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors la barre latérale n'a pas de section d'administration
    Et la barre latérale ne propose pas "Imports"

  @ecran
  Scénario: CA-3 Fenêtre étroite
    Alors la barre latérale passe au-dessus du contenu sous 800 px avec des cibles d'au moins 44 px
