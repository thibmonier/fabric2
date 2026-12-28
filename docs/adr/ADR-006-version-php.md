# ADR-006 — PHP 8.6 retenu (spike de compatibilité du sprint 1)

- **Statut** : Accepté
- **Date** : 2026-12-28
- **Références** : TASK-001, tech-spec §2.3, CDC §13

## Contexte

La spécification technique vise PHP 8.6 avec FrankenPHP 1.14, Symfony 8.2 et API Platform 5, mais signale que la
compatibilité d'API Platform 5 et de Symfony UX Live Components avec PHP 8.6 reste à vérifier avant le sprint 1. Un repli
sur PHP 8.5 (`1.14-php8.5`) était prévu.

## Décision

**PHP 8.6 est retenu, sans repli.** Le spike (TASK-001) a installé les paquets cibles dans l'image
`dunglas/frankenphp:1.14.3-php8.6` (PHP 8.6.1) : aucun conflit Composer, `cache:clear` et la construction du conteneur
Symfony passent.

| Composant | Version retenue |
|-----------|-----------------|
| PHP | 8.6.1 |
| FrankenPHP | 1.14.3 (Caddy 2.11) |
| Symfony | 8.2.2 |
| API Platform | 5.1.1 |
| Doctrine ORM / DBAL | 3.8 / 4.6 |
| Symfony UX Live Component | 3.9.1 (résolu sans conflit ; non installé au sprint 1, aucun écran n'en a besoin) |
| PostgreSQL | 17 (`postgres:17.12-alpine`) |

Deux écarts liés à PHP 8.6 :

- **Couverture** : ni `xdebug` ni `pcov` ne sont publiés pour PHP 8.6 par `install-php-extensions`. L'image de
  développement compile `pcov` depuis un commit épinglé de son dépôt (le build réussit). À remplacer par
  `install-php-extensions pcov` dès qu'il est publié.
- **Cache** : pas d'APCu ni de Redis pour PHP 8.6, conformément à la tech-spec (cache PostgreSQL).

## Alternatives

| Option | État |
|--------|------|
| PHP 8.5 (`1.14-php8.5`) | disponible, non nécessaire ; reste le repli si une dépendance casse sous 8.6 |

## Conséquences

- ✅ Alignement sur le CDC ; `composer.json` impose `php >=8.6` et fixe la plateforme à 8.6.1.
- ⚠️ La compilation de `pcov` allonge le build de l'image de développement.
- ⚠️ Revoir cet ADR si un paquet de la stack devient incompatible avec une version mineure de PHP 8.6.
