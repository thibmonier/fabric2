# ADR-002 — Interface Twig et Live Components, API complète en parallèle

- **Statut** : Accepté
- **Date** : 2026-12-28
- **Références** : CDC §13 (ADR-02), API-01, API-02, FR-019, NFR-025, NFR-030 à NFR-033

## Contexte

Le CDC laisse le choix entre une interface rendue par le serveur (Twig, Stimulus, Live Components) et un client
JavaScript séparé qui consomme l'API. Il impose par ailleurs que toute action de l'écran existe dans l'API (API-01) avec
les mêmes règles et les mêmes droits (API-02). Le prototype doit être réalisé rapidement par une personne, être
accessible (WCAG 2.2 AA) et tenir 2 secondes à l'affichage.

## Décision

Interface rendue par le serveur avec Twig, Stimulus et Symfony UX Live Components, assets servis par AssetMapper (sans
chaîne de construction Node). Les contrôleurs Twig, les Live Components et les opérations API Platform appellent les
**mêmes handlers applicatifs** et passent par les **mêmes voters**. Un test de parité liste les actions de l'interface et
échoue si l'une d'elles n'a pas d'opération API correspondante. Les graphiques ECharts sont pilotés par un contrôleur
Stimulus, avec un tableau de données rendu par Twig sous chaque graphique.

## Alternatives

| Option | Raison du rejet |
|--------|-----------------|
| Client JavaScript séparé (React, Vue) sur l'API | double pile à maintenir seul, gestion d'état et accessibilité à reconstruire, authentification par jeton à sécuriser ; gain non nécessaire au prototype |
| Twig seul, sans API | contraire à API-01 et API-03 |

## Conséquences

- ✅ Une pile, un rendu accessible par défaut (HTML sémantique), première page rapide, pas de jeton côté navigateur.
- ✅ L'API reste complète et documentée : un client JavaScript ou mobile reste possible au lot 1 sans refonte.
- ⚠️ Chaque fonction est exposée deux fois (écran, API) : coût limité par les handlers partagés, contrôlé par le test de parité.
- ⚠️ Live Components × PHP 8.6 à vérifier avant le sprint 1 (même vérification qu'API Platform).
