# language: fr
Fonctionnalité: Sonde de disponibilité
  Afin que la plateforme sache si l'application répond
  En tant qu'exploitant
  Je veux une sonde publique qui ne dépend d'aucune session

  Scénario: La sonde répond sans session
    Quand j'appelle "GET" "/sante"
    Alors la réponse a le statut 200
    Et la réponse JSON contient "statut" égal à "ok"
