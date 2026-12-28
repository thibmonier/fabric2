# language: fr
# Story: US-037
Fonctionnalité: Mon compte
  Afin de vérifier mes informations et gérer mes préférences
  En tant qu'utilisateur de l'application
  Je veux un écran Mon compte avec mon identité, mon rôle, mon mode de connexion et mon thème

  Contexte:
    Soit les profils de démonstration chargés
    Et l'environnement "test"

  @ecran
  Scénario: CA-1 Informations depuis le menu utilisateur
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/accueil"
    Et j'ouvre "Mon compte" depuis le menu utilisateur
    Alors l'écran Mon compte affiche le nom "Camille", le rôle "Chef de projet", le mode "Profil simulé" et le thème "Clair"
    Et l'écran Mon compte ne propose ni mot de passe ni e-mail

  @ecran
  Scénario: CA-2 Thème enregistré comme depuis l'en-tête
    Quand je choisis le profil "Camille" sur la page de connexion
    Et j'ouvre l'écran "/mon-compte"
    Et je choisis le thème sombre depuis Mon compte
    Alors le thème appliqué dès le premier rendu est "sombre"
    Et l'écran Mon compte affiche le thème "Sombre"

  @ecran
  Scénario: CA-3 Non connecté
    Quand j'appelle "GET" "/mon-compte"
    Alors je suis renvoyé vers la page de connexion
