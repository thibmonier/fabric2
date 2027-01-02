<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Shared\Domain\Horloge;
use App\Shared\Domain\JourCivilDeParis;

/**
 * Horloge de l'environnement `test` : figée (règle 07, jamais de test dépendant du jour réel).
 *
 * Source de l'instant, par priorité : `figer()` (une étape Behat ou un test), puis la variable HORLOGE_TEST
 * (posée par tests/bootstrap.php, ou à la main pour rejouer la suite à une autre date), puis l'heure réelle.
 * Statique : le noyau est redémarré entre deux requêtes du client de test, un état d'instance serait perdu.
 */
final class HorlogeFigee implements Horloge
{
    use JourCivilDeParis;

    public const string PAR_DEFAUT = '2026-12-16T10:00:00+01:00';

    private static ?string $force = null;

    public function maintenant(): \DateTimeImmutable
    {
        return self::instant();
    }

    public static function instant(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::$force ?? self::variable() ?? 'now');
    }

    /** Équivalent de `new \DateTimeImmutable($expression)` mais relatif à l'horloge, dans le fuseau métier (« today -9 days », « monday this week »). */
    public static function relatif(string $expression): \DateTimeImmutable
    {
        return self::instant()->setTimezone(new \DateTimeZone('Europe/Paris'))->modify($expression);
    }

    public static function figer(string $instant): void
    {
        self::$force = $instant;
    }

    public static function degeler(): void
    {
        self::$force = null;
    }

    /** « -8 days », « +60 days » : jour civil (Europe/Paris) décalé par rapport au jour de l'horloge, au format Y-m-d. */
    public static function jour(string $decalage = ''): string
    {
        $jour = self::jourDe(new \DateTimeZone('Europe/Paris'));

        return ('' === $decalage ? $jour : $jour->modify($decalage))->format('Y-m-d');
    }

    /** Lundi de la semaine de l'horloge, décalé de `$semaines` semaines. */
    public static function lundi(int $semaines = 0): \DateTimeImmutable
    {
        return self::jourDe(new \DateTimeZone('Europe/Paris'))->modify('monday this week')->modify(\sprintf('%+d weeks', $semaines));
    }

    private static function jourDe(\DateTimeZone $fuseau): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::instant()->setTimezone($fuseau)->format('Y-m-d'), $fuseau);
    }

    private static function variable(): ?string
    {
        $valeur = $_SERVER['HORLOGE_TEST'] ?? $_ENV['HORLOGE_TEST'] ?? null;

        return \is_string($valeur) && '' !== $valeur ? $valeur : null;
    }
}
