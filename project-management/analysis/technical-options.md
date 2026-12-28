# Options techniques — Pilotage de La Fabrique

> Rédigé le 2026-12-28. Recommandations à confirmer en phase Conception (`/bear-workflow:design`) et par les ADR du CDC §13.
> Sources : voir [`research-summary.md`](research-summary.md#sources-consultées-le-2026-12-28).

## 1. Évaluation par composant

| Composant | Options | Recommandation | Raison | ADR |
| --- | --- | --- | --- | --- |
| Architecture | Monolithe modulaire / services séparés | **Monolithe modulaire** (un module par domaine du CDC §13, DDD/hexagonal) | Une personne, un déploiement, transmission simple | ADR-01 |
| Interface | Twig + Stimulus + Live Components / client JS consommant l'API | **Twig + Live Components** pour le prototype, avec API-01 imposant que tout passe aussi par l'API | Rapidité seul ; API-02 garantit la parité des droits | ADR-02 |
| Statistiques | Calcul à la volée / faits quotidiens historisés | **Faits quotidiens** par projet et personne dès le lot 0 (même sur 6 mois fictifs) | Tendances 12 mois, mois figés (FIN-09), < 2 s | ADR-03 |
| Connecteurs | Un adaptateur par outil / format commun + adaptateurs | **Format commun d'import** (lot source → validation → correspondance → anomalies), adaptateur CSV d'abord | Everwin sans API publique ; INT-04/INT-05 | ADR-04 |
| Hébergement prototype | Railway / Clever Cloud / Upsun / infra Conserto | **Railway** pour la démonstration en données fictives (D3) | Imposé ; journaux US acceptables seulement pour du fictif | ADR-05 |
| Hébergement production | Railway / hébergeur européen ISO 27001 / infra Conserto | **À trancher** ; Railway peu probable (pas d'engagement UE-only, journaux US, ISO 27001 non attesté) | CR-05, CR-11 | ADR-05 |
| Serveur PHP | FrankenPHP 1.14 (PHP 8.6) / image `php8.5` | **FrankenPHP 1.14 PHP 8.6**, repli `1.14-php8.5` documenté | PT-06 ; extensions 8.6 incomplètes | — |
| File et planification | Messenger Doctrine (PostgreSQL LISTEN/NOTIFY) / Redis / RabbitMQ | **Messenger Doctrine + Scheduler** ; `auto_setup` désactivé en production, migrations explicites | Pas d'extension redis ; LISTEN/NOTIFY amélioré en Symfony 8.1 | — |
| Cache | APCu / Redis / PostgreSQL / filesystem | **Cache Symfony sur PostgreSQL (PDO) ou filesystem** | APCu et redis non publiés pour PHP 8.6 | — |
| Graphiques | Apache ECharts / Chart.js + chartjs-chart-matrix / Highcharts | **Apache ECharts** (Apache 2.0) | Heatmap et séries longues natives, module ARIA et motifs (decal) ; Highcharts payant pour un usage interne en entreprise, licence à acheter au nom de Conserto | — |
| IA (D8) | OpenAI projets UE / Azure EU Data Zones / Bedrock ou Vertex UE (Claude) / Mistral (France) | **Pas de choix** : critères = traitement UE contractuel, non-rétention dans le DPA, contrat au nom de Conserto, exposition CLOUD Act évaluée | Données fictives au prototype : décision non bloquante | — |
| Authentification | Profils simulés / OIDC entreprise | **Deux profils simulés** au prototype (API-02), interface d'authentification prête pour OIDC (SEC-01) | Fournisseur d'identité non confirmé | — |
| CI | GitHub Actions / GitLab CI | **Selon D2** (dépôt privé personnel → probablement GitHub Actions) ; PHPStan max, tests, analyse des dépendances et de l'image (SEC-06) | — | — |

### Points de vigilance techniques

- **ECharts** : l'accessibilité est désactivée par défaut et le composant ARIA doit être importé explicitement ; pas de
  navigation clavier par point. Le tableau de données exigé sous chaque graphique (CDC §12) compense.
- **API Platform 5 × PHP 8.6** : aucune déclaration officielle trouvée ; à vérifier sur la matrice CI du dépôt
  `api-platform/core` avant le sprint 1 (PT-06).
- **PHP 8.6** : nouvelles dépréciations (ex. `spl_object_hash()`, valeur retournée par un destructeur) — CI avec
  dépréciations en erreur.

## 2. Accès aux sources (préparation lot 1)

| Source | Accès attendu | Constat | Test à mener |
| --- | --- | --- | --- |
| Everwin SX | « API ou export à préciser » | Aucune API publique documentée ; import/export Excel attesté ; base SQL Server ou Oracle | PT-01 : obtenir un export réel sur 3 projets ; demander à l'éditeur si une API existe pour la version installée |
| Float | Confirmé | Jeton Bearer ; droits du jeton = droits du propriétaire (CDC) ; seul le propriétaire crée le jeton | PT-03 : connecteur `GET` uniquement, test refusant toute autre méthode |
| GitLab | Confirmé | `read_api` en lecture ; vulnérabilités probablement réservées aux rôles Developer et plus | Lot 1 : jeton de groupe `read_api`, vérifier pipelines, déploiements, vulnérabilités par rôle |
| SharePoint | À obtenir | Hors périmètre lot 0/1 | Lot 2 |
| Salesforce | À obtenir | Hors périmètre lot 0/1 | Lot 4 |

## 3. Décisions D1 à D8

| N° | Décision | Statut CDC | Impact lot 0 | Impact lot 1 | Apport de la recherche |
| --- | --- | --- | --- | --- | --- |
| D1 | Mandat et accès aux données | Validé | Tests PT-01..03 autorisés | — | — |
| D2 | Propriété du code, réutilisation | Proposé | **Bloquant** : cadre du dépôt et de la CI | Transmission | Choix de CI dépend de l'hébergement du dépôt |
| D3 | Hébergement | Proposé | Railway pour le fictif | **Bloquant** | Railway : journaux US, pas d'UE-only ; préparer le repli |
| D4 | Outil commercial avant SharePoint | À trancher | — | — | Lot 2 |
| D5 | Finances visibles par le CP | Proposé | Droits des profils simulés | Droits réels | — |
| D6 | Journée de référence Float/Everwin | À trancher | Jeu fictif à aligner | **Bloquant** | — |
| D7 | Données RH importées | Proposé | — | — | Lot 4 |
| D8 | Fournisseur d'IA | À trancher | Non bloquant (fictif) | **Bloquant pour IA-01..03** | Critères de choix ci-dessus |

## 4. Points à compléter (CDC §18) classés

| Point | Bloquant lot 0 | Bloquant lot 1 |
| --- | --- | --- |
| Export réel Everwin (champs, détail, montants) | Oui (PT-01, test à part) | Oui |
| Liste des projets actifs avec type, CP, identifiant par outil | Oui (PT-02, test à part) | Oui |
| Emplacement du budget vendu, des lots et de l'échéancier | Non | Oui |
| Validation des formules §10 par la finance | Non (fictif) | Oui |
| Tarif journalier moyen réalisé (390 à 520 €) | Non | Oui |
| Durée d'une journée, conversion Float/Everwin (D6) | Non | Oui |
| Fournisseur d'identité de l'entreprise | Non | Oui |
| Jeton Float créé par le propriétaire du compte | Oui (PT-03) | Oui |
| Temps disponible par semaine | Pour PT-08 | Oui |
| Coût mensuel d'hébergement, sauvegarde, supervision | Non | Oui |
| Responsable de la maintenance | Non | Avant production |

Lots suivants (hors portée de cette analyse) : outil prospects (D4), échelle de probabilité, construction du budget,
contenu Salesforce, accès direction et référent RH, règles par site.
