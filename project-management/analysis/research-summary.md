# Synthèse de la recherche — Pilotage de La Fabrique

> Phase : Analyse (track Enterprise) · Rédigé le 2026-12-28 · Portée : lot 0 (prototype) en détail, préparation du lot 1
> Source principale : `Cahier des charges — Pilotage de La Fabrique/Cahier des charges — Pilotage de La Fabrique.md` (ci-après **CDC**).
> Les références (PT-xx, Dx, PRJ-xx, INT-xx, SEC-xx, IA-xx) sont celles du CDC et restent stables.

## 1. Problème

Les données de pilotage de La Fabrique (≈ 30 personnes, 25 facturables, Nantes et Rennes) sont réparties dans
cinq outils (Everwin SX, Float, GitLab, SharePoint, Salesforce). Aucun ne donne à lui seul la marge d'un projet,
la charge à venir et l'état de la facturation. Le reporting hebdomadaire est manuel (CDC §2).

**Coût de l'inaction** : dérives détectées tard, facturation en retard, reporting chronophage pour les chefs de projet.

## 2. Parties prenantes

| Partie prenante | Rôle | Intérêt principal |
| --- | --- | --- |
| Chef de projet (CP) | Utilisateur principal lot 1 | Voir en un écran si son projet est rentable, facturé, staffé ; saisir peu (< 10 min/semaine) |
| Directeur de La Fabrique (DP) | Utilisateur principal lot 1, décideur | Repérer en 1 minute les projets à traiter (PT-05, ACC-09) |
| Finance | Utilisatrice lot 3 ; valide les formules §10 | Formules uniques, rapprochement Everwin |
| Administrateur | Exploitation | Connecteurs, correspondances, journal ; aucune donnée financière/RH |
| Direction Conserto | Mandat (D1), propriété du code (D2) | Transmission propre, conformité ISO 27001 |
| Responsable sécurité, DPO, CSE | Hébergement (D3), IA (D8), AIPD | Données réelles hors du prototype, information des salariés |

## 3. Ce que le prototype doit prouver (CDC « Ce qu'il doit prouver »)

| Réf. | Question | Où se joue la réponse | Apport de la recherche |
| --- | --- | --- | --- |
| PT-01 | Everwin permet-il dérive et marge ? | Test hors application, sur extraits autorisés | **Aucune API publique documentée trouvée** ; seul l'import/export Excel est attesté. Hypothèse de travail : export fichier → INT-05 devient le chemin nominal, pas le secours |
| PT-02 | Relier projets et personnes entre outils | Test hors application ; INT-01 | Rien de public : dépend des identifiants réels. Prévoir la table de correspondance dès le modèle |
| PT-03 | Float en lecture seule ? | Connecteur sur échantillon | Float s'authentifie par jeton Bearer ; **pas de preuve publique d'un jeton restreint en lecture** (une page trouvée concerne un autre produit, Float Financial). Garder l'hypothèse du CDC : blocage côté connecteur + test (SEC-05) |
| PT-04 | Point hebdo < 10 min | 2 CP, deux essais | Dépend du préremplissage (PRJ-11) : critère produit, pas technique |
| PT-05 | 3 projets en difficulté trouvés en < 1 min | Directeur, 12 projets fictifs | Dépend du jeu de données fictif (cas sains, dérive, incomplets, incohérents) et d'ACC-09/ACC-10 |
| PT-06 | La pile tient-elle ensemble ? | Déploiement Railway | PHP 8.6 GA le 19/11/2026 ; FrankenPHP 1.14 l'embarque par défaut ; **redis/apcu non publiés pour 8.6** ; compatibilité API Platform 5 × PHP 8.6 non confirmée officiellement |
| PT-07 | L'IA fait-elle gagner du temps ? | IA-01 sur 10 cas fictifs | Données fictives uniquement → aucun blocage D8 pour le prototype |
| PT-08 | Effort du lot 1 | Mesure du temps par récit | **Temps disponible par semaine inconnu** : la mesure doit être faite en heures réelles par récit |

Décision de fin de prototype : PT-01, PT-02, PT-04, PT-05 bloquants ; PT-03, PT-06, PT-07 non bloquants (CDC).

## 4. Principales conclusions

1. **Everwin est le principal inconnu technique.** Aucune documentation d'API publique ; l'import fichier
   (INT-05) doit être conçu comme voie principale. Le format commun des connecteurs (ADR-04) est donc
   prioritaire dès le sprint 1.
2. **Float : le risque d'écriture reste entier.** Hypothèse du CDC (jeton = droits du propriétaire) à
   conserver ; le connecteur ne doit exposer que des appels `GET`, et un test le prouve (SEC-05, PT-03).
3. **GitLab : `read_api` suffit pour la lecture**, mais l'accès aux vulnérabilités demande probablement un rôle
   supérieur à Reporter. PRJ-18 est hors prototype ; à tester au lot 1.
4. **Pile technique viable avec une précaution** : éviter toute dépendance à redis/apcu (déjà prévu :
   PostgreSQL pour files et cache). Messenger Doctrine sur PostgreSQL utilise LISTEN/NOTIFY, amélioré en
   Symfony 8.1. Garder une image `php8.5` en repli si une dépendance bloque (PT-06 non bloquant).
5. **Hébergement Railway : plus restrictif que le CDC ne l'indique.** Les journaux sont stockés en US West
   (90 jours, non supprimables), et Railway n'offre **aucun engagement contractuel de traitement UE-only**.
   Acceptable pour des données fictives ; pour des données réelles, le repli européen ISO 27001 devient
   probable (D3, ADR-05).
6. **IA (D8)** : plusieurs fournisseurs offrent une résidence UE (OpenAI projets UE, Azure EU Data Zones,
   Bedrock/Vertex EU, Mistral hébergé en France) ; les garanties de non-rétention sont contractuelles et
   à vérifier dans chaque DPA. IAG-08 (point d'accès unique) protège le choix.
7. **Marché** : les PSA (Kantata, Certinia, Sage Intacct, Teamwork, Productive…) couvrent marge et prévision,
   mais aucun résultat ne cible le contexte ESN français (forfait + centres de services, Everwin). La
   comparaison avec Power BI et les rapports natifs Everwin/Float (risque §17) reste à faire en lot 0.

## 5. Recommandations pour le PRD

- Limiter les FR P0 au périmètre du prototype (CDC « Périmètre ») ; marquer le reste en P1/P2 avec son lot.
- Écrire INT-05 (import CSV) comme exigence P0 nominale, et INT-01 (correspondance) comme fondation.
- Faire des droits (API-02) et des règles de calcul (§10) des NFR testables, pas des détails d'implémentation.
- Ajouter au PRD une section « Hypothèses à valider » reprenant PT-01..PT-08 et les seuils proposés.
- Porter en questions ouvertes : temps disponible, formules finance, D2/D3/D6/D8.

Détails : [`constraints.md`](constraints.md) · [`risks-opportunities.md`](risks-opportunities.md) · [`technical-options.md`](technical-options.md)

## Sources (consultées le 2026-12-28)

- [FrankenPHP 1.14.0 — notes de version](https://newreleases.io/project/github/php/frankenphp/release/v1.14.0)
- [FrankenPHP — problèmes connus](https://frankenphp.dev/docs/known-issues)
- [Drupal — calendrier et dépréciations PHP 8.6](https://www.drupal.org/i/3608511)
- [api-platform/core sur Packagist](https://packagist.org/packages/api-platform/core) · [Changelog API Platform](https://api-platform.com/docs/changelog)
- [Symfony 8.1 — améliorations Messenger](https://symfony.com/blog/new-in-symfony-8-1-messenger-improvements) · [Documentation Messenger](https://symfony.com/doc/current/messenger)
- [Float — authentification API](https://developer.float.com/overview_authentication.html)
- [GitLab — portées des jetons](https://docs.gitlab.com/security/tokens/access_token_scopes/) · [Jetons de projet](https://docs.gitlab.com/ee/user/project/settings/project_access_tokens) · [Permissions fines](https://docs.gitlab.com/auth/tokens/fine_grained_access_tokens)
- [Everwin SX — versions 2024-2025](https://www.everwin.fr/docs/sx_versions_2024-2025.pdf) · [Fiche produit Everwin SX](https://www.batiproduits.com/fiche/produits/solution-erp-pour-les-besoins-en-logiciel-de-gesti-p247231660.html)
- [Railway — conformité](https://docs.railway.com/enterprise/compliance) · [Résidence des journaux](https://station.railway.com/questions/data-residency-of-logs-for-services-in-e-3ae78aee) · [Pays de traitement](https://station.railway.com/questions/processing-and-remote-access-countries-f-dc86f4ec)
- [OpenAI — résidence des données en Europe](https://openai.com/index/introducing-data-residency-in-europe/) · [Fournisseurs LLM européens](https://www.premai.io/blog/european-llm-apis) · [Passerelles UE](https://www.requesty.ai/blog/eu-ai-gateways-data-residency)
- [Teamwork — PSA pour cabinets de conseil 2026](https://www.teamwork.com/blog/best-psa-software-for-consultancies/) · [Certinia Services Forecasting](https://www.cpapracticeadvisor.com/2026/04/22/certinia-launches-forecasting-platform-for-professional-services-firms/182047/)
