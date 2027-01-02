### Modifié

- US-065 : l'administrateur ouvre les fiches projet en lecture (liste des projets, fiche, sous-écrans et API de lecture), comme le directeur ; son menu propose « Projets ». Son accueil, la liste des alertes et ses règles de masquage des coûts ne changent pas.

### Corrigé

- US-065 : la fiche d'un projet et ses API répondaient 404 à l'administrateur alors que la décision du PO du 02/01/2027 lui en donne la lecture.

### Sécurité

- US-065 : l'administrateur n'écrit jamais (403 sur toute écriture de projet) ; les notes et la préparation du point par l'IA (appels facturés) lui sont désormais refusées explicitement (`PROJET_NOTER`, `PROJET_PREPARER_POINT`). Nouveau droit `PROJETS_PILOTER` (chef de projet et directeur) pour l'accueil des projets et la liste des alertes.
