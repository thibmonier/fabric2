### Sécurité

- Audits de pré-clôture du sprint 7 : un besoin de staffing a une période de 2 ans au plus et une fin au plus tard 3 ans après aujourd'hui, un projet porte 50 besoins au plus, un profil est refusé quand la liste des profils connus est vide ; les écritures JSON de l'API (`POST /api/v1/projets/{id}/besoins`, arbitrages) répondent 415 en `application/problem+json` hors `Content-Type: application/json`.

### Modifié

- Audits de pré-clôture du sprint 7 : contraste du graphique du staffing du projet (surface de la carte), focus sur le résumé d'erreurs du formulaire « Déclarer un besoin », liens du résumé de 44 px, bordure d'erreur sur tous les champs, zones de tableau atteignables au clavier, étiquettes de graphique lisibles à 375 px, libellés d'intercontrat explicites (« semaine la plus exposée », « moyenne S… à S… »), titre « Staffing — projet ».
- Audits de pré-clôture du sprint 7 : carnet de commandes et staffing mensuels lus sans LATERAL ni EXISTS corrélé ; image Playwright de `Tools/verifier-mobile.sh` en v1.66.1.

### Corrigé

- Tests indépendants de la date du jour : l'horloge de l'environnement `test` est figée (`App\Tests\Support\HorlogeFigee`, 16/12/2026 par défaut, rejouable avec `HORLOGE_TEST=<instant ISO>`), les tests calculent leurs dates relatives par rapport à elle, une étape Behat « Soit nous sommes le jj/mm/aaaa » permet de choisir le jour d'un scénario. Les suites cassaient depuis le 01/01/2027 (« 2026-11 », jour de la semaine, minuit Paris/UTC) sans changement du code de production.
