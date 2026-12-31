### Corrigé

- Tests indépendants de la date du jour : l'horloge de l'environnement `test` est figée (`App\Tests\Support\HorlogeFigee`, 16/12/2026 par défaut, rejouable avec `HORLOGE_TEST=<instant ISO>`), les tests calculent leurs dates relatives par rapport à elle, une étape Behat « Soit nous sommes le jj/mm/aaaa » permet de choisir le jour d'un scénario. Les suites ne cassaient plus depuis le 01/01/2027 (« 2026-11 », jour de la semaine, minuit Paris/UTC) sans changement du code de production.
