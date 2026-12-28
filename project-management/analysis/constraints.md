# Contraintes — Pilotage de La Fabrique

> Rédigé le 2026-12-28 · Références : CDC (cahier des charges). Statut : **ferme** (imposée), **proposée** (à valider), **ouverte** (inconnue).

## Techniques

| ID | Contrainte | Statut | Origine |
| --- | --- | --- | --- |
| CT-01 | PHP 8.6, Symfony 8.2, FrankenPHP/Caddy, API Platform (OpenAPI) | Ferme (PT-06) | CDC §13 |
| CT-02 | Symfony 8.2 maintenu jusqu'à fin juillet 2027 : montée 8.3 puis 8.4 LTS à planifier | Ferme | CDC §13 |
| CT-03 | Aucune extension redis/apcu (pas de version publiée pour PHP 8.6) ; PostgreSQL sert aussi de file et de cache | Ferme | CDC §13, FrankenPHP 1.14 |
| CT-04 | Images Docker PHP 8.6 sans mbstring ni PECL : extensions installées explicitement (`install-php-extensions`) | Ferme | FrankenPHP 1.14 |
| CT-05 | Lecture seule sur tous les outils sources ; aucune écriture (Float compris) | Ferme | CDC §4, SEC-05 |
| CT-06 | Toute fonction de l'écran existe dans l'API ; mêmes règles et droits sur les deux accès | Ferme | API-01, API-02 |
| CT-07 | Un connecteur doit pouvoir être remplacé par un fichier CSV, même contrôle et même résultat | Ferme | INT-05 |
| CT-08 | Imports rejouables sans doublon | Ferme | INT-04 |
| CT-09 | Imports isolés des requêtes utilisateurs (Messenger + Scheduler) | Ferme | CDC §13 |
| CT-10 | Une seule formule par indicateur, commune à tous les écrans | Ferme ; formules proposées | CDC §10 |
| CT-11 | Interface Twig + Stimulus + Live Components, à confirmer face à un client JS (ADR-02) | Proposée | CDC §13 |
| CT-12 | Une seule bibliothèque de graphiques, couvrant cartes de chaleur et séries longues | Ferme ; choix ouvert | CDC §13 |
| CT-13 | Même image Docker de la recette à la production ; migrations versionnées | Ferme | CDC §13, « Un code conservé » |
| CT-14 | Point d'accès unique aux modèles d'IA ; application utilisable IA désactivée | Ferme | IAG-06, IAG-08 |
| CT-15 | Qualité : PHPStan max, PER-CS 3.0, couverture ≥ 80 %, toutes les règles de calcul et tous les droits testés | Ferme | CLAUDE.md, CDC §13 |

## Business et organisation

| ID | Contrainte | Statut | Origine |
| --- | --- | --- | --- |
| CB-01 | Développement à titre personnel, hors temps de travail, dépôt privé | Proposée (D2) | CDC §1 |
| CB-02 | Aucun code venant d'un autre projet ; transmission totale à Conserto si concluant, sans copie conservée | Proposée (D2) | CDC §1 |
| CB-03 | Le prototype devient la v0 : modules, modèle de données lot 1, droits, CI faits correctement dès le sprint 1 | Ferme | CDC « Un code conservé » |
| CB-04 | Backlog de l'outil réel produit seulement après la décision de lancer | Ferme | CDC §15 |
| CB-05 | Aucun écran sans maquette validée (maquettes v0 validées le 24/12/2026) | Ferme | CDC §12 |
| CB-06 | Hors périmètre : saisie des temps, congés, paie, émission de factures, planification quotidienne, tickets | Ferme | CDC §2 |
| CB-07 | Dates et charges non fixées | Ouverte | CDC §16 |

## Réglementaires et sécurité

| ID | Contrainte | Statut | Origine |
| --- | --- | --- | --- |
| CR-01 | Données fictives uniquement en développement, démonstration et IA (12 projets, 25 personnes, 6 mois) | Ferme | SEC-08, CDC « Données » |
| CR-02 | Tests PT-01..PT-03 sur extraits autorisés, sans envoi vers Railway ni IA ; accord écrit préalable | Ferme (D1 validée) | CDC |
| CR-03 | Refus par défaut ; droits identiques à l'écran, dans l'API, les exports et les totaux ; total masqué s'il révèle un coût individuel | Ferme | CDC §3 |
| CR-04 | Le CP ne voit jamais le coût d'une personne | Proposée (D5) | CDC §1 |
| CR-05 | Périmètre ISO 27001 de Conserto pour toute donnée réelle | Ferme | CDC §14 |
| CR-06 | RGPD : information des salariés et du CSE avant mise en service dès le lot 1 (temps et staffing nominatifs) | Ferme | CDC §14 |
| CR-07 | AIPD probablement requise au lot 4 (profilage RH) ; décision du DPO | Ouverte | CDC §14, CNIL |
| CR-08 | AI Act : IA-04 et IA-09 qualifiées par un juriste avant conception | Ferme (lots 2 et 4) | CDC §11 |
| CR-09 | Aucune mesure individuelle de performance (GitLab, temps) ; pouls d'équipe non nominatif | Ferme | PRJ-14, PRJ-18, CDC §8 |
| CR-10 | Notes personnelles, données RH individuelles et pouls d'équipe jamais envoyés à un modèle ; pseudonymisation avant envoi | Ferme | CDC §11, IAG-04 |
| CR-11 | Railway : journaux stockés aux États-Unis (US West, 90 jours) et pas d'engagement UE-only → données fictives seulement | Ferme (constat) | Recherche 2026-12-28 |

## Ressources

| ID | Contrainte | Statut | Origine |
| --- | --- | --- | --- |
| CRS-01 | Une seule personne développe et maintient | Ferme | CDC §17 |
| CRS-02 | Temps disponible par semaine | **Ouverte** (non chiffré au 2026-12-28) | CDC §18 |
| CRS-03 | Pas d'équipe DevOps : PaaS, image unique, CI simple | Ferme | CDC §13 |
| CRS-04 | Second mainteneur à désigner avant la production | Ouverte | CDC §17 |
| CRS-05 | Coût mensuel d'hébergement, sauvegarde, supervision et IA non chiffré | Ouverte | CDC §18 |

## Données sources (préparation lot 1)

| ID | Contrainte | Statut |
| --- | --- | --- |
| CD-01 | Everwin : aucune API publique documentée ; export fichier présumé | Ouverte (PT-01) |
| CD-02 | Float en heures, Everwin en jours : une seule règle de conversion | Ouverte (D6) |
| CD-03 | Jeton Float créé par le propriétaire du compte uniquement | Ferme (CDC §18) |
| CD-04 | Identifiants des projets et personnes différents selon l'outil | Ferme (PT-02, INT-01) |
| CD-05 | Budget vendu, découpage en lots et échéancier : emplacement inconnu | Ouverte (CDC §18) |
