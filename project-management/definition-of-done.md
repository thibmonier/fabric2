# Definition of Done — prototype (lot 0)

Une story est « done » quand **tous** les points ci-dessous sont vrais. Pile : PHP 8.6, Symfony 8.2, FrankenPHP,
API Platform, Doctrine / PostgreSQL, Twig + Live Components (voir [tech-spec.md](./tech-spec.md)).

## Code

- [ ] Revue faite (relecture de la PR, même par l'auteur seul avec la checklist de revue) et PR fusionnée en squash
- [ ] Conventions : PER-CS 3.0, Conventional Commits, `// Story: US-xxx` sur les fichiers principaux
- [ ] SOLID, KISS : méthodes < 20 lignes, aucune règle métier dans un contrôleur, un gabarit ou une ressource API
- [ ] Frontières de modules respectées (Deptrac vert) ; `Domain` sans dépendance à Symfony ni Doctrine

## Tests

- [ ] TDD : chaque critère d'acceptation a au moins un test (PHPUnit ou Behat) qui a d'abord échoué
- [ ] Rouge d'abord : un commit `test(<scope>): …` dont le test **échoue** précède le commit `feat(<scope>): …` qui le fait passer ; la revue de story le vérifie dans `git log`
- [ ] Couverture ≥ 80 % (globale et sur le code de la story) ; **100 % des formules §10 et des droits touchés**
- [ ] Intégration sur PostgreSQL réel ; droits testés par l'écran **et** par l'API avec les profils CP et DP
- [ ] Parcours E2E Behat/Panther mis à jour si la story change un parcours principal
- [ ] Infection sur le domaine touché : MSI ≥ 80 %
- [ ] CI verte ; aucun test instable (horloge injectée, pas de `sleep`)
- [ ] Tests parallèles : un test n'écrit que dans sa base (`TEST_TOKEN`) et son dossier de dépôts (`var/imports/test<N>`), sans dépendre d'un ordre ; `composer quality` reste sous 5 minutes (référence : README)
- [ ] Phrases Behat préfixées par l'écran (« Sur la fiche projet, … », « sur le point hebdomadaire, … ») pour éviter les `Ambiguous step` entre contextes ; `composer etapes-behat` (dans `composer quality`) échoue si deux définitions ont la même phrase
- [ ] Écran : comparé à sa maquette (clair et sombre) sur l'aperçu HTTP du worker (`Tools/lancer-apercu.sh <projet> <port>`, voir README) ; les écarts observés sont listés dans la fiche, section « Écarts admis avec la maquette »
- [ ] Écran : `Tools/verifier-mobile.sh --maquette --ecran=<profil>:<chemin>=<maquette>` lancé (README, « Comparaison écran / maquette ») et `var/mobile/comparaison/rapport.md` joint à la fin de la lane ; différences voulues consignées dans « Écarts admis avec la maquette »
- [ ] Écran : rapport `var/mobile/comparaison/<lane>/rapport.md` (`Tools/verifier-mobile.sh --maquette --lane=<lane> --ecran=…`, clair et sombre, produit sur la tête de la lane). `Tools/fusionner-lane.sh` **refuse** toute lane qui modifie `templates/`, `assets/styles/` ou `src/**/Presentation/Web` sans lui ; seul contournement : `--sans-rapport=<motif>` avec la note du PO dans la fiche, journalisé dans `var/fusions.log` (TASK-378)
- [ ] Écran : tableau « Comparaison à la maquette » (élément de la maquette → livré → écart admis et raison, **écrans non livrés compris**) rempli dans la fiche de la story AVANT la revue, d'après `project-management/templates/user-story.md`. `Tools/fusionner-lane.sh` **refuse** toute lane d'écran dont la fiche modifiée n'a pas ce tableau complet (`Tools/verifier-tableau-maquette.php`) ; seul contournement : `--sans-tableau=<motif>` avec la note du PO, journalisé dans `var/fusions.log` (TASK-481)
- [ ] Écran : `Tools/verifier-mobile.sh` lancé sur l'écran à 375 px en clair et en sombre (README, « Vérification mobile ») : aucun défilement horizontal, aucun débordement, cibles tactiles ≥ 44 px

## Critères par couche

| Couche | Critère |
|--------|---------|
| UI | WCAG 2.2 AA (axe-core sans erreur, navigation clavier), statut avec libellé, tableau sous chaque graphique, lisible sans défilement à 1 440 px, français |
| API | opération API pour chaque action d'écran (test de parité vert), mêmes voters, erreurs RFC 9457, OpenAPI exporté sans rupture non annoncée |
| Persistance | migration Doctrine versionnée et réversible, contraintes et index de l'ERD, historisation auteur et date des saisies |

## Qualité et sécurité

- [ ] PHPStan niveau max sans erreur ni nouvelle ligne de baseline
- [ ] API < 200 ms (p95) et écran < 2 s sur le jeu fictif ; pas de N+1 (≤ 15 requêtes SQL par page)
- [ ] `composer audit` et scan d'image sans vulnérabilité critique ou haute
- [ ] Aucun secret, aucune donnée réelle, aucune donnée personnelle complète dans le code, les tests ou les journaux

## Documentation

- [ ] Tech-spec, ERD ou api.md mis à jour si la story les change ; ADR si une décision d'architecture est prise
- [ ] Fusion de lane (orchestrateur) : `Tools/fusionner-lane.sh <branche>` (fusion puis `Tools/verifier-avant-push.sh`, journal `var/fusions.log`, README « Lanes parallèles ») ; la lane suivante n'est fusionnée qu'après un « OK » ; échec : arrêt, jamais de défaite automatique (`--defaire-si-echec` sur demande)
- [ ] Base de lane : worktree créé par `Tools/creer-worktree-lane.sh` (base consignée dans `var/lanes.log`) ; `Tools/fusionner-lane.sh` refuse une lane absente du journal ou dont la base enregistrée n'est pas dans son historique ni dans celui du sprint, avec le message pour la recréer ; seul contournement : `--outrepasser-base=<motif>`, journalisé (TASK-377)
- [ ] Audits de pré-clôture (sécurité, technique) : rapport selon `Tools/modele-rapport-audit.md` écrit, même partiel, **avant le premier tiers du budget de tours** puis complété ; un audit qui s'arrête sans rapport est relancé sur le périmètre restant (« Non vérifié ») (TASK-379)
- [ ] CHANGELOG : un fragment `changelog.d/US-0NN.md` (Keep a Changelog, format dans `changelog.d/README.md`) ; ne jamais modifier `CHANGELOG.md` en lane, `Tools/assembler-changelog.sh <version>` l'assemble en fin de sprint

## Déploiement et validation

- [ ] Image construite par la CI et déployée sur l'environnement demo (Railway, données fictives), migrations appliquées
- [ ] Démonstration de la story sur demo validée par le Product Owner (critères d'acceptation cochés dans `.bmad/sprint-status.yaml`)
