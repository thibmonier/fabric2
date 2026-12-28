# Registre des risques et opportunités — Pilotage de La Fabrique

> Rédigé le 2026-12-28. R-01 à R-11 reprennent le CDC §17 ; R-12 et suivants viennent de la recherche.
> Probabilité / Impact : Faible, Moyenne, Forte / Moyen, Fort, Très fort.

## Risques

| ID | Risque | Prob. | Impact | Mitigation | Lot | Lien |
| --- | --- | --- | --- | --- | --- | --- |
| R-01 | Connexion à des données internes sans autorisation | Moyenne | Très fort | Données fictives jusqu'à D1 ; tests à part sur extraits autorisés | 0 | D1, SEC-08 |
| R-02 | Données Everwin insuffisantes pour une marge au forfait | Forte | Fort | Test sur 3 projets ; coûts par profil saisis dans l'application | 0 | PT-01 |
| R-03 | Projets et personnes nommés différemment selon l'outil | Forte | Fort | Table de correspondance, liste des anomalies | 0 | PT-02, INT-01 |
| R-04 | Les CP y voient une double saisie | Moyenne | Fort | Préremplissage, 10 min max, abandon du reporting actuel | 0 | PT-04, PRJ-11 |
| R-05 | Outil perçu comme une surveillance | Moyenne | Fort | Aucune mesure individuelle, information préalable des équipes et du CSE | 1 | CR-06, CR-09 |
| R-06 | Périmètre trop large pour une personne seule | Forte | Fort | Un lot en service avant d'ouvrir le suivant ; prototype limité à 4 écrans | 0 | CRS-01 |
| R-07 | Outil dépendant d'une seule personne | Forte | Moyen | Documentation, ADR, second mainteneur avant la production | 1 | CRS-04 |
| R-08 | Affaires en vente absentes ou mal renseignées | Forte | Moyen | Saisie minimale dans l'application | 2 | D4, STF-03 |
| R-09 | Outil du marché ou module existant suffisant | Moyenne | Moyen | Comparaison rapide avec Power BI, rapports Everwin/Float, PSA du marché en lot 0 | 0 | — |
| R-10 | Données internes transmises à un fournisseur d'IA | Moyenne | Très fort | D8, pseudonymisation, journal des appels, IA coupable par fonction | 1 | IAG-03..06 |
| R-11 | Alertes trop nombreuses, donc ignorées | Forte | Moyen | 5 alertes au plus, fausses alertes mesurées, seuils ajustables | 0 | ACC-03, IA-02 |
| R-12 | Everwin sans API exploitable : imports manuels permanents | Forte | Fort | Concevoir l'import fichier (INT-05) comme voie nominale ; format commun des connecteurs dès le sprint 1 (ADR-04) | 0 | PT-01, CD-01 |
| R-13 | Jeton Float sans restriction de droits : écriture possible par erreur | Moyenne | Fort | Client HTTP limité à `GET`, test automatisé qui échoue sur toute autre méthode, jeton révocable dédié | 0 | PT-03, SEC-05 |
| R-14 | Dépendance PHP incompatible avec 8.6 (API Platform, bibliothèques tierces, extensions) | Moyenne | Moyen | Vérifier chaque dépendance avant adoption ; CI sur 8.6 ; repli image `php8.5` documenté | 0 | PT-06, CT-04 |
| R-15 | Fin de maintenance Symfony 8.2 en juillet 2027 pendant le lot 1 | Forte | Moyen | Montée 8.3 planifiée au backlog ; aucune API dépréciée ; Rector en CI | 1 | CT-02 |
| R-16 | Railway inacceptable pour des données réelles (journaux US, pas d'engagement UE) | Forte | Fort | Ne rien lier à Railway hors image Docker ; ADR-05 avec repli européen ISO 27001 avant le lot 1 | 1 | D3, CR-11 |
| R-17 | Droits fuyant par les totaux, exports ou API (coût individuel déductible) | Moyenne | Très fort | Droits vérifiés dans une seule couche, tests de droits sur UI et API, règle de masquage des petits effectifs | 0 | API-02, CR-03 |
| R-18 | Formules §10 non validées par la finance : chiffres contestés | Moyenne | Fort | Formules isolées et testées ; validation finance avant le lot 1 ; prototype en données fictives | 0 | CDC §18 |
| R-19 | Temps disponible inconnu : estimations PT-08 impossibles | Forte | Moyen | Mesure du temps réel par récit dès le sprint 1 | 0 | PT-08, CRS-02 |
| R-20 | Vulnérabilités GitLab inaccessibles avec un rôle Reporter | Moyenne | Faible | Tester les rôles au lot 1 ; PRJ-18 dégradé sans vulnérabilités | 1 | PRJ-18 |
| R-21 | Accessibilité des graphiques insuffisante (WCAG 2.2 AA) | Moyenne | Moyen | Tableau de données sous chaque graphique (exigence CDC), ARIA activée, couleur jamais seule | 0 | CDC §12 |

## Opportunités

| ID | Opportunité | Valeur | Condition |
| --- | --- | --- | --- |
| O-01 | Remplacer le reporting hebdomadaire manuel dès le lot 1 | Temps CP et DP récupéré chaque semaine | PT-04 positif |
| O-02 | Import fichier comme voie nominale : démarrage sans dépendre des API éditeurs | Moins de risque de calendrier | Format commun ADR-04 |
| O-03 | API complète (API-01) : exports et outils tiers sans développement spécifique | Réutilisation par Power BI ou d'autres outils | Contrat OpenAPI publié |
| O-04 | PostgreSQL seul (file, cache, statistiques) | Moins de composants à exploiter et sécuriser | CT-03 |
| O-05 | Symfony UX Live Components : écrans riches sans client JS séparé | Vitesse de réalisation pour une personne seule | ADR-02 |
| O-06 | IA-01 en données fictives : mesure de valeur sans exposition | Décision D8 éclairée par des chiffres | PT-07 |
| O-07 | Image Docker portable : changement d'hébergeur sans réécriture | Repli ISO 27001 possible | CT-13 |
