### Sécurité

- Audits sprint 8 : une alerte, un risque ou le temps d'un projet hors périmètre répond 404 (écran et API), 403 seulement pour qui voit sans pouvoir modifier (le directeur).
- Audits sprint 8 : l'accueil du chef de projet (écran et API) n'expose plus les projets évalués ni les échecs du dernier contrôle des alertes, seulement son horodatage.

### Modifié

- Audits sprint 8 : `Horloge::aujourdhui()` (jour civil de Paris) remplace les recopies dans les handlers.
- Audits sprint 8 : le dashboard Projets ne lit le temps que des projets retenus par les filtres (23 ms à 2,5 ms sur 100 000 lignes de temps avec un filtre).
- Audits sprint 8 : une valeur de filtre inconnue sur les dashboards Projets, Finance et Staffing affiche la page avec un message et un lien de réinitialisation (l'API garde sa 422).
- Audits sprint 8 : le retard du contrôle des alertes est journalisé par la tâche planifiée, plus à chaque lecture.

### Corrigé

- Audits sprint 8 : nuage « Marge à terminaison selon la dérive » sans libellés tronqués ni superposés, avec légende des formes ; « Sous la marge vendue ».
- Audits sprint 8 : le point hebdomadaire compte les actions échues au lieu de « Non alimenté ».
- Audits sprint 8 : bandeau administrateur sans doublon, deux-points orphelin de la fiche, ligne redondante et colonnes égales du staffing, format des dates du temps, onglets d'alertes défilants à 375 px, carte d'échéancier en `role="status"`.
- Audits sprint 8 : une santé calculée sans fait du jour est journalisée au lieu d'être perdue en silence.
