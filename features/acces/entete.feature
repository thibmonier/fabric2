# language: fr
# Story: US-029
Fonctionnalité: En-tête et menu utilisateur
  Afin d'accéder à mon compte et de me déconnecter depuis n'importe quel écran
  En tant qu'utilisateur de l'application
  Je veux un en-tête avec recherche, thème, mon identité et un menu utilisateur

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 En-tête complet
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors l'en-tête propose la recherche, la mention "Données fictives" et le sélecteur de thème "Clair, Sombre"
    Et l'en-tête montre l'avatar "C", le nom "Camille" et le rôle "Chef de projet"

  @ecran
  Scénario: CA-2 Menu utilisateur
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors le menu utilisateur propose "Mon compte, Se déconnecter"
    Et le menu utilisateur se ferme avec Échap et rend le focus à son bouton

  @ecran
  Scénario: CA-3 Recherche
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Alors la recherche envoie le terme au paramètre "q" de "/projets" en GET

  @ecran
  Scénario: CA-4 Déconnexion
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Et je me déconnecte
    Et j'appelle "GET" "/accueil"
    Alors je suis renvoyé vers la page de connexion
